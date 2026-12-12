<?php

namespace App\Filament\Pages;

use App\Filament\Support\Access;
use App\Filament\Support\Fields;
use App\Models\Customer;
use App\Models\Package;
use App\Services\Identity;
use App\Services\Pricing;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class PricePreview extends Page
{
    use Access;

    protected const PERMISSION = 'finance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $title = 'Pratinjau harga';

    protected static ?string $slug = 'preview-harga';

    protected static string|\UnitEnum|null $navigationGroup = 'Bisnis';

    protected string $view = 'filament.price-preview';

    public ?array $data = [];

    public ?array $result = null;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Repeater::make('cart')->label('Paket')->schema([
                Select::make('package_id')->label('Paket aktif')->options(fn () => Package::where('type', 'paid')->where('is_active', true)->pluck('name', 'id'))->required(),
                Fields::integer('quantity', 'Kuantitas', Pricing::MAX_UNITS, 1)->default(1)->required(),
            ])->columns(2)->minItems(1)->maxItems(Pricing::MAX_UNITS),
            Fields::text('voucher', 'Voucher', 60),
            Fields::text('email', 'Email pelanggan')->email(),
            Fields::text('whatsapp', 'WhatsApp pelanggan', 35),
        ]);
    }

    public function calculate(): void
    {
        self::authorise();
        $data = $this->form->getState();
        $email = filled($data['email'] ?? null) ? strtolower($data['email']) : null;
        $phone = filled($data['whatsapp'] ?? null) ? Identity::phone($data['whatsapp']) : null;
        $result = app(Pricing::class)->calculate(array_values($data['cart']), $data['voucher'] ?? null, [
            'email' => $email, 'whatsapp' => $phone, 'id' => $email ? Customer::where('email', $email)->value('id') : null,
        ]);
        $this->result = $result['totals'];
    }
}
