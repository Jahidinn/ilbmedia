<?php

namespace App\Filament\Pages;

use App\Filament\Support\Access;
use App\Filament\Support\Fields;
use App\Models\ActivityLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class Activity extends Page implements HasTable
{
    use Access, InteractsWithTable;

    protected const PERMISSION = 'audit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?string $title = 'Log aktivitas';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected string $view = 'filament.table';

    public function table(Table $table): Table
    {
        return $table->query(ActivityLog::query())->stackedOnMobile()->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('action')->label('Aktivitas')->searchable(),
                TextColumn::make('order_id')->label('ID pesanan'),
                TextColumn::make('user_id')->label('ID admin'),
                TextColumn::make('created_at')->label('Waktu WIB')->dateTime('d/m/Y H:i', config('ilb.timezone'))->sortable(),
            ])->filters([Fields::dateFilter('created_at')])->recordActions([
                Action::make('detail')->label('Detail')->modalSubmitAction(false)->modalContent(fn (ActivityLog $record) => view('filament.activity', compact('record'))),
            ]);
    }
}
