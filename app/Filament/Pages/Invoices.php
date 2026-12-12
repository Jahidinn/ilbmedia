<?php

namespace App\Filament\Pages;

use App\Filament\Support\Access;
use App\Filament\Support\Fields;
use App\Models\Invoice;
use App\Services\Labels;
use App\Services\Notices;
use App\Services\OrderAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class Invoices extends Page implements HasTable
{
    use Access, InteractsWithTable;

    protected const PERMISSION = 'finance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $title = 'Invoice';

    protected static ?string $slug = 'invoices';

    protected static string|\UnitEnum|null $navigationGroup = 'Bisnis';

    protected string $view = 'filament.table';

    public function table(Table $table): Table
    {
        return $table->query(Invoice::query()->with('order'))->stackedOnMobile()->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')->label('Nomor invoice')->searchable(),
                TextColumn::make('order.code')->label('Pesanan')->searchable(),
                TextColumn::make('order.totals.total')->label('Total')->formatStateUsing(fn ($state) => Labels::rupiah((int) $state)),
                Fields::status('status', 'Status'),
                TextColumn::make('created_at')->label('Terbit WIB')->dateTime('d/m/Y H:i', config('ilb.timezone'))->sortable(),
            ])->filters([Fields::dateFilter('created_at')])->recordActions([
                Action::make('preview')->label('Preview')->url(fn (Invoice $record) => route('admin.invoice', [$record->order, 'preview' => 1]))->openUrlInNewTab(),
                Action::make('download')->label('Unduh PDF')->url(fn (Invoice $record) => route('admin.invoice', $record->order)),
                Action::make('resend')->label('Kirim akses invoice')->requiresConfirmation()->action(function (Invoice $record) {
                    self::authorise();
                    Notices::send($record->order, 'invoice.resend', 'Invoice pesanan', 'Anda dapat mengunduh invoice dari halaman detail pesanan.', route('track'), (string) Str::uuid());
                    app(OrderAccess::class)->issue($record->order);
                    Notification::make()->title('Email masuk antrean')->success()->send();
                }),
            ]);
    }
}
