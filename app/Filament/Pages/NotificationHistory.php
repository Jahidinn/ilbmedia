<?php

namespace App\Filament\Pages;

use App\Filament\Support\Access;
use App\Filament\Support\Fields;
use App\Models\NotificationLog;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class NotificationHistory extends Page implements HasTable
{
    use Access;
    use InteractsWithTable;

    protected const PERMISSION = 'audit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?string $slug = 'riwayat-notifikasi';

    protected static ?string $title = 'Riwayat notifikasi';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected string $view = 'filament.table';

    public function table(Table $table): Table
    {
        $statuses = ['queued' => 'Antrean', 'sent' => 'Terkirim', 'failed' => 'Gagal'];

        return $table->query(NotificationLog::query())->stackedOnMobile()->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('event')->label('Jenis pemberitahuan')->searchable()->wrap(),
                TextColumn::make('recipient')->label('Penerima')->searchable()->wrap(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => $statuses[$state] ?? $state),
                TextColumn::make('created_at')->label('Waktu (WIB)')->dateTime('d/m/Y H:i', config('ilb.timezone')),
            ])->filters([
                SelectFilter::make('status')->label('Status')->options($statuses),
                Fields::dateFilter('created_at'),
            ]);
    }
}
