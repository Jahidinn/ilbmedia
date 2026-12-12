<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AdminSessions;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user instanceof User) {
                app(AdminSessions::class)->forget(request(), $event->user);
            }
        });
    }
}
