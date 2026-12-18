<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Overview;
use App\Http\Middleware\AdminActive;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        TextColumn::configureUsing(fn (TextColumn $column) => $column->wrap());

        Table::configureUsing(fn (Table $table) => $table
            ->stackedOnMobile()
            ->filtersTriggerAction(fn (Action $action) => $action->slideOver()->label('Filter')->modalHeading('Filter'))
            ->filtersResetAction(fn (Action $action) => $action->color('gray')));
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->profile()
            ->multiFactorAuthentication([AppAuthentication::make()->recoverable()])
            ->brandName('ILB Media Admin')
            ->darkMode(false)
            ->viteTheme('resources/css/admin.css')
            ->renderHook(PanelsRenderHook::SCRIPTS_AFTER, fn () => app(\Illuminate\Foundation\Vite::class)('resources/js/pickers.js'))
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_AFTER, fn () => view('filament.public-home-link'))
            ->sidebarWidth('17rem')
            ->sidebarCollapsibleOnDesktop()
            ->unsavedChangesAlerts()
            ->navigationGroups(['Operasional', 'Bisnis', 'Website', 'Pengaturan', 'Bantuan'])
            ->colors([
                'primary' => Color::hex('#064580'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Overview::class])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                AdminActive::class,
            ], isPersistent: true);
    }
}
