<?php

namespace App\Filament\Pages;

use App\Filament\Support\Fields;
use App\Models\Package;
use App\Models\Promotion;
use App\Models\Voucher;
use App\Services\MidtransMethod;
use App\Services\Reporting;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?string $slug = 'laporan';

    protected static ?string $title = 'Laporan';

    protected static string|\UnitEnum|null $navigationGroup = 'Bisnis';

    protected string $view = 'filament.reports';

    public ?array $data = [];

    public array $filters = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->canDo('finance') || auth()->user()?->canDo('operations');
    }

    public function mount(): void
    {
        $this->form->fill([
            'start' => now(config('ilb.timezone'))->startOfMonth()->toDateString(),
            'end' => today(config('ilb.timezone'))->toDateString(),
        ]);
        $this->filters = $this->data;
    }

    public function form(Schema $schema): Schema
    {
        $fields = [
            DatePicker::make('start')->label('Dari tanggal WIB'),
            DatePicker::make('end')->label('Sampai tanggal WIB')->afterOrEqual('start'),
            Select::make('package_id')->label('Paket')->options(fn () => Package::pluck('name', 'id'))->searchable(),
            Select::make('type')->label('Jenis paket')->options(['paid' => 'Berbayar', 'free' => 'Free', 'collaboration' => 'Kolaborasi']),
            Select::make('pic')->label('PIC')->options(fn () => Fields::people()),
        ];
        if (auth()->user()->canDo('finance')) {
            $fields = array_merge($fields, [
                Select::make('payment_status')->label('Status pembayaran')->options(['paid' => 'Lunas', 'pending' => 'Menunggu', 'expired' => 'Kedaluwarsa', 'refunded' => 'Refund', 'partially_refunded' => 'Refund sebagian', 'no_payment_required' => 'Tanpa pembayaran']),
                Select::make('channel')->label('Metode pembayaran')->options(MidtransMethod::LABELS),
                Select::make('voucher')->label('Voucher')->options(fn () => Voucher::pluck('code', 'id'))->searchable(),
                Select::make('promotion')->label('Promo')->options(fn () => Promotion::pluck('name', 'id'))->searchable(),
            ]);
        }

        return $schema->statePath('data')->columns(3)->components($fields);
    }

    public function applyFilters(): void
    {
        abort_unless(self::canAccess(), 403);
        $this->filters = $this->form->getState();
    }

    public static function download(Request $request, Reporting $reporting)
    {
        abort_unless(self::canAccess(), 403);
        $finance = $request->user()->canDo('finance');
        $settlement = $request->query('view') === 'settlement';
        abort_if($settlement && ! $finance, 403);
        $filters = $request->validate([
            'start' => 'nullable|date_format:Y-m-d', 'end' => 'nullable|date_format:Y-m-d',
            'package_id' => 'nullable|integer', 'pic' => 'nullable|integer',
            'type' => ['nullable', Rule::in(['paid', 'free', 'collaboration'])],
            'payment_status' => [Rule::excludeIf(! $finance), 'nullable', 'string', 'max:30'],
            'channel' => [Rule::excludeIf(! $finance), 'nullable', Rule::in(array_keys(MidtransMethod::LABELS))],
            'voucher' => [Rule::excludeIf(! $finance), 'nullable', 'integer'],
            'promotion' => [Rule::excludeIf(! $finance), 'nullable', 'integer'],
        ]);

        return $settlement ? $reporting->exportSettlement($filters) : $reporting->export($filters, $finance);
    }
}
