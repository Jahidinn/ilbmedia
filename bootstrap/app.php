<?php

use App\Http\Middleware\AdminActive;
use App\Http\Middleware\ResponseHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin.active' => AdminActive::class]);
        $middleware->append(ResponseHeaders::class);
        if (env('ILB_TRUST_PROXY', false)) {
            $middleware->trustProxies(at: '*');
        }
        $middleware->redirectGuestsTo(fn () => route('filament.admin.auth.login'));
        $middleware->preventRequestForgery(except: ['webhooks/xendit/*', 'webhooks/midtrans/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password']);
    })->create();
