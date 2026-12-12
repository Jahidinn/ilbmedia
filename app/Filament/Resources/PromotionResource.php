<?php

namespace App\Filament\Resources;

use App\Filament\Support\Access;
use App\Filament\Support\DiscountFields;
use App\Models\DiscountUsage;
use App\Models\Promotion;
use App\Services\Audit;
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

class PromotionResource extends Resource
{
    use Access;

    protected const PERMISSION = 'finance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $model = Promotion::class;

    protected static ?string $navigationLabel = 'Manajemen Promo';

    protected static ?string $pluralModelLabel = 'Manajemen Promo';

    protected static ?string $slug = 'promotions';

    protected static string|\UnitEnum|null $navigationGroup = 'Bisnis';

    public static function form(Schema $schema): Schema
    {
        return $schema->components(DiscountFields::promotion());
    }

    public static function table(Table $table): Table
    {
        return $table->stackedOnMobile()->columns([
            TextColumn::make('name')->label('Nama')->searchable()->sortable(),
            TextColumn::make('label')->label('Label'),
            TextColumn::make('starts_at')->label('Mulai')->dateTime('d/m/Y H:i', config('ilb.timezone')),
            TextColumn::make('expires_at')->label('Berakhir')->dateTime('d/m/Y H:i', config('ilb.timezone')),
            TextColumn::make('period')->label('Periode')->state(fn (Promotion $record) => match (true) {
                ! $record->is_active => 'Nonaktif',
                $record->starts_at?->isFuture() === true => 'Mendatang',
                $record->expires_at?->isPast() === true => 'Berakhir',
                default => 'Aktif',
            }),
            IconColumn::make('is_active')->label('Aktif')->boolean(),
        ])->headerActions([
            CreateAction::make()->mutateDataUsing(fn ($data) => self::normalise($data))
                ->after(fn (Promotion $record) => Audit::record('promotion.created', context: ['id' => $record->id])),
        ])->recordActions([
            EditAction::make()->mutateDataUsing(fn ($data) => self::normalise($data))
                ->after(fn (Promotion $record) => Audit::record('promotion.updated', context: ['id' => $record->id])),
            Action::make('usage')->label('Riwayat penggunaan')->modalSubmitAction(false)
                ->modalContent(fn (Promotion $record) => view('filament.discount-usage', [
                    'rule' => $record,
                    'kind' => 'promotion',
                    'usages' => DiscountUsage::with('order', 'customer')->where('kind', 'promotion')->where('discount_id', $record->id)->latest()->limit(50)->get(),
                ])),
        ]);
    }

    public static function normalise(array $data): array
    {
        return DiscountFields::verifyBundle($data);
    }

    public static function getPages(): array
    {
        return ['index' => ListPromotionRules::route('/')];
    }
}
