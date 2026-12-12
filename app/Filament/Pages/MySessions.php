<?php

namespace App\Filament\Pages;

use App\Filament\Support\Fields;
use App\Models\AdminSession;
use App\Services\AdminSessions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class MySessions extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?string $slug = 'sesi-saya';

    protected static ?string $title = 'Sesi saya';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected string $view = 'filament.table';

    public function table(Table $table): Table
    {
        $sessions = app(AdminSessions::class);

        return $table->query($sessions->active(auth()->user()))->stackedOnMobile()->defaultSort('last_seen_at', 'desc')
            ->columns([
                TextColumn::make('user_agent')->label('Browser atau perangkat')->placeholder('Informasi browser tidak tersedia')->wrap(),
                TextColumn::make('last_seen_at')->label('Terakhir aktif (WIB)')->dateTime('d/m/Y H:i', config('ilb.timezone')),
                TextColumn::make('device')->label('Sesi')->state(fn (AdminSession $record) => $record->session_hash === $sessions->hash(request()) ? 'Perangkat ini' : 'Perangkat lain'),
            ])->recordActions([
                Action::make('revoke')->label('Akhiri sesi')->color('danger')->requiresConfirmation()
                    ->visible(fn (AdminSession $record) => $record->session_hash !== $sessions->hash(request()))
                    ->action(function (AdminSession $record) use ($sessions) {
                        $sessions->revokeOther(request(), $record->id);
                        Notification::make()->title('Sesi perangkat diakhiri')->success()->send();
                    }),
            ])->headerActions([
                Action::make('logoutEverywhere')->label('Keluar dari semua perangkat')->color('danger')
                    ->schema([Fields::text('password', 'Password saat ini')->password()->required()->rule('current_password')])
                    ->action(function (array $data) use ($sessions) {
                        $sessions->logoutEverywhere(request(), $data['password']);

                        return redirect()->route('filament.admin.auth.login');
                    }),
            ]);
    }
}
