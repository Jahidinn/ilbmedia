<?php

use App\Models\PaymentAttempt;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit;
use App\Services\Maintenance;
use App\Services\PaymentGateway;
use App\Services\PaymentLifecycle;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

Artisan::command('ilb:admin:create {--if-none}', function () {
    $role = Role::where('name', 'Super Admin')->first();
    if (! $role) {
        $this->error('Jalankan migration dan production seeder dahulu.');

        return 1;
    }
    if ($this->option('if-none') && User::where('role_id', $role->id)->where('active', true)->exists()) {
        return 0;
    }
    $name = $this->ask('Nama');
    $email = strtolower(trim((string) $this->ask('Email')));
    $password = $this->secret('Password (minimal 12 karakter)');
    $confirm = $this->secret('Konfirmasi password');
    $validator = Validator::make(['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirm], [
        'name' => 'required|string|max:190', 'email' => 'required|email:rfc|max:190|unique:users,email',
        'password' => ['required', 'confirmed', 'max:100', Password::min(12)],
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }
    $user = User::create(['name' => $name, 'email' => $email, 'password' => $password, 'role_id' => $role->id, 'active' => true]);
    Audit::record('admin.created_cli', context: ['id' => $user->id]);
    $this->info('Super Admin berhasil dibuat.');

    return 0;
})->purpose('Buat Super Admin secara interaktif');

Artisan::command('ilb:admin:reset {email}', function () {
    $user = User::where('email', strtolower($this->argument('email')))->whereNotNull('role_id')->first();
    if (! $user) {
        $this->error('Admin tidak ditemukan.');

        return 1;
    }
    $password = $this->secret('Password baru (minimal 12 karakter)');
    $confirm = $this->secret('Konfirmasi password');
    if (! is_string($password) || strlen($password) < 12 || strlen($password) > 100 || $password !== $confirm) {
        $this->error('Password atau konfirmasi tidak valid.');

        return 1;
    }
    $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
    Audit::record('admin.password_reset_cli', context: ['id' => $user->id]);
    $this->info('Password telah diperbarui.');

    return 0;
})->purpose('Reset password admin melalui terminal');

Artisan::command('ilb:reconcile {attempt?}', function () {
    $query = PaymentAttempt::query()->where(fn ($q) => $q->whereNotNull('request_id')->orWhere('provider', 'midtrans'));
    if ($id = $this->argument('attempt')) {
        $attempt = $query->findOrFail($id);
        app(PaymentGateway::class)->driver($attempt)->reconcile($attempt);
        $this->info('Rekonsiliasi selesai.');

        return 0;
    }
    $failed = 0;
    $query->where(fn ($q) => $q->whereIn('status', PaymentLifecycle::ACTIVE)
        ->orWhereHas('refunds', fn ($r) => $r->whereIn('status', ['pending', 'unknown'])))
        ->chunkById(30, function ($attempts) use (&$failed) {
            foreach ($attempts as $attempt) {
                try {
                    app(PaymentGateway::class)->driver($attempt)->reconcile($attempt);
                } catch (Throwable $error) {
                    $failed++;
                    logger()->warning('Rekonsiliasi pembayaran belum selesai.', ['attempt' => $attempt->id, 'exception' => $error::class]);
                }
            }
        });

    return $failed ? 1 : 0;
})->purpose('Cocokkan status permintaan pembayaran dengan penyedia pembayaran');

Artisan::command('ilb:maintenance', function () {
    app(Maintenance::class)->run();
})->purpose('Tandai insight terlambat, kirim reminder, dan bersihkan akses kedaluwarsa');

Schedule::command('ilb:maintenance')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('ilb:reconcile')->everyFifteenMinutes()->withoutOverlapping(30);
