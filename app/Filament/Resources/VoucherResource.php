<?php

namespace App\Filament\Resources;

use App\Filament\Support\Access;
use App\Filament\Support\DiscountFields;
use App\Filament\Support\Fields;
use App\Models\DiscountUsage;
use App\Models\Voucher;
use App\Services\Audit;
use App\Services\Identity;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VoucherResource extends Resource
{
    use Access;

    protected const PERMISSION = 'finance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?string $model = Voucher::class;

    protected static ?string $navigationLabel = 'Manajemen Voucher';

    protected static ?string $pluralModelLabel = 'Manajemen Voucher';

    protected static ?string $slug = 'vouchers';

    protected static string|\UnitEnum|null $navigationGroup = 'Bisnis';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Fields::text('code', 'Kode', 60)->alphaDash()->unique(ignoreRecord: true)->required(),
            Fields::text('eligible_email', 'Email pelanggan tertentu')->email(),
            Fields::text('eligible_whatsapp', 'WhatsApp pelanggan tertentu'),
            ...DiscountFields::common(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->stackedOnMobile()->columns([
            TextColumn::make('name')->label('Nama')->searchable()->sortable(),
            TextColumn::make('code')->label('Kode')->searchable(),
            TextColumn::make('starts_at')->label('Mulai')->dateTime('d/m/Y H:i', config('ilb.timezone')),
            TextColumn::make('expires_at')->label('Berakhir')->dateTime('d/m/Y H:i', config('ilb.timezone')),
            IconColumn::make('is_active')->label('Aktif')->boolean(),
        ])->headerActions([
            CreateAction::make()->mutateDataUsing(fn ($data) => self::normalise($data))
                ->after(fn (Voucher $record) => Audit::record('voucher.created', context: ['id' => $record->id])),
        ])->recordActions([
            EditAction::make()->mutateDataUsing(fn ($data) => self::normalise($data))
                ->after(fn (Voucher $record) => Audit::record('voucher.updated', context: ['id' => $record->id])),
            Action::make('usage')->label('Riwayat penggunaan')->modalSubmitAction(false)
                ->modalContent(fn (Voucher $record) => view('filament.discount-usage', [
                    'rule' => $record,
                    'kind' => 'voucher',
                    'usages' => DiscountUsage::with('order', 'customer')->where('kind', 'voucher')->where('discount_id', $record->id)->latest()->limit(50)->get(),
                ])),
        ]);
    }

    public static function normalise(array $data): array
    {
        $data['code'] = strtoupper($data['code']);
        $data['eligible_email'] = filled($data['eligible_email'] ?? null) ? strtolower($data['eligible_email']) : null;
        $data['eligible_whatsapp'] = filled($data['eligible_whatsapp'] ?? null) ? Identity::phone($data['eligible_whatsapp']) : null;

        return $data;
    }

    public static function getPages(): array
    {
        return ['index' => ListVoucherRules::route('/')];
    }
}
