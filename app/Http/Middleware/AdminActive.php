<?php

namespace App\Http\Middleware;

use App\Services\AdminSessions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminActive
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->active && $request->user()?->role, 403);

        if (! app(AdminSessions::class)->register($request)) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Sesi ini sudah diakhiri.'], 401)
                : redirect()->route('filament.admin.auth.login');
        }

        return $next($request);
    }
}
