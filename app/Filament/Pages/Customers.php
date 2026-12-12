<?php

namespace App\Filament\Pages;

use App\Filament\Support\Access;
use App\Models\Customer;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class Customers extends Page implements HasTable
{
    use Access, InteractsWithTable;

    protected const PERMISSION = 'operations';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $slug = 'pelanggan';

    protected static ?string $title = 'Pelanggan';

    protected static string|\UnitEnum|null $navigationGroup = 'Bisnis';

    protected string $view = 'filament.table';

    public function table(Table $table): Table
    {
        return $table->query(Customer::query()->withCount('orders'))->stackedOnMobile()->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('whatsapp')->label('WhatsApp')->searchable(),
                TextColumn::make('orders_count')->label('Pesanan')->sortable(),
            ]);
    }
}
