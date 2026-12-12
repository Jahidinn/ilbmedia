<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Accounts
{
    public const PERMISSIONS = ['operations' => 'Operasional', 'finance' => 'Keuangan', 'catalog' => 'Manajemen paket', 'website' => 'Konten website', 'settings' => 'Pengaturan layanan', 'accounts' => 'Admin dan role', 'audit' => 'Log dan sistem'];

    public function save(User $record, array $data): User
    {
        return DB::transaction(function () use ($record, $data) {
            $super = Role::where('name', 'Super Admin')->lockForUpdate()->firstOrFail();
            $user = auth()->user();
            if (! $user->canDo('accounts') || ($user->role_id !== $super->id && ($record->role_id === $super->id || (int) $data['role_id'] === $super->id))) {
                abort(403);
            }
            if ($record->exists) {
                $record = User::lockForUpdate()->findOrFail($record->id);
                if ($record->active && $record->role_id === $super->id && (! $data['active'] || (int) $data['role_id'] !== $super->id)
                    && ! User::where('role_id', $super->id)->where('active', true)->whereKeyNot($record->id)->exists()) {
                    throw ValidationException::withMessages(['data.role_id' => 'Super Admin aktif terakhir harus dipertahankan.']);
                }
            }
            if ($user->role_id !== $super->id) {
                $newRole = Role::findOrFail($data['role_id']);
                abort_unless(empty(array_diff($newRole->permissions, $user->role->permissions))
                    && (! $record->exists || empty(array_diff($record->role?->permissions ?? [], $user->role->permissions))), 403);
            }
            if (blank($data['password'] ?? null)) {
                unset($data['password']);
            } else {
                $record->remember_token = Str::random(60);
            }
            $data['email'] = strtolower($data['email']);
            $record->fill($data)->save();
            Audit::record('admin.saved', context: ['id' => $record->id, 'role' => $record->role_id, 'active' => $record->active]);

            return $record;
        }, 3);
    }
}
