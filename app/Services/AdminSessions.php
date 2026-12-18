<?php

namespace App\Services;

use App\Models\AdminSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AdminSessions
{
    public function canOpenDashboard(Request $request): bool
    {
        $user = $request->user('web');

        return $user?->canAccessPanel(\Filament\Facades\Filament::getPanel('admin'))
            && $this->active($user)->where('session_hash', $this->hash($request))->exists();
    }

    public function register(Request $request): bool
    {
        $user = $request->user();
        $session = AdminSession::query()->firstOrCreate(['session_hash' => $this->hash($request)], [
            'user_id' => $user->id,
            'user_agent' => Str::limit($request->userAgent() ?? '', 248, ''),
            'last_seen_at' => now(),
        ]);
        if ($session->user_id !== $user->id || $session->revoked_at) {
            return false;
        }
        if ($session->last_seen_at->lt(now()->subMinutes(5))) {
            AdminSession::whereKey($session->id)->whereNull('revoked_at')->update(['last_seen_at' => now()]);
        }

        return true;
    }

    public function active(User $user): Builder
    {
        return AdminSession::query()->where('user_id', $user->id)->whereNull('revoked_at')
            ->where('last_seen_at', '>=', now()->subMinutes(max(1, (int) config('session.lifetime')) + 5));
    }

    public function hash(Request $request): string
    {
        return hash('sha256', $request->session()->getId());
    }

    public function forget(Request $request, User $user): void
    {
        if ($request->hasSession()) {
            AdminSession::where('user_id', $user->id)->where('session_hash', $this->hash($request))
                ->whereNull('revoked_at')->update(['revoked_at' => now()]);
        }
    }

    public function revokeOther(Request $request, int $id): void
    {
        $user = $request->user();
        $updated = $this->active($user)->where('session_hash', '!=', $this->hash($request))
            ->whereKey($id)->update(['revoked_at' => now()]);
        abort_unless($updated === 1, 404);
        Audit::record('admin.session_revoked', context: ['session' => $id]);
    }

    public function logoutEverywhere(Request $request, #[\SensitiveParameter] string $password): void
    {
        $user = $request->user();
        Auth::logoutOtherDevices($password);
        AdminSession::where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        Audit::record('admin.sessions_revoked');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
