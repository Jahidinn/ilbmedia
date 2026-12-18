<?php

namespace App\Filament\Resources;

use App\Filament\Support\Access;
use App\Filament\Support\Fields;
use App\Models\OrderItem;
use App\Models\Package;
use App\Services\Audit;
use App\Services\Labels;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class PackageResource extends Resource
{
    use Access;

    protected const PERMISSION = 'catalog';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $model = Package::class;

    protected static ?string $navigationLabel = 'Manajemen Paket';

    protected static ?string $modelLabel = 'paket';

    protected static ?string $pluralModelLabel = 'Manajemen Paket';

    protected static string|\UnitEnum|null $navigationGroup = 'Bisnis';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Fields::text('name', 'Nama')->required(),
            Fields::text('slug', 'Slug')->alphaDash()->unique(ignoreRecord: true)->required(),
            Select::make('type')->label('Jenis')->options(['paid' => 'Berbayar', 'free' => 'Free', 'collaboration' => 'Kolaborasi'])->required()->live()->disabled(fn (?Package $record) => $record && OrderItem::where('package_id', $record->id)->exists()),
            Fields::integer('price', 'Harga (Rp)', 10000000)->required()->default(0)->visible(fn ($get) => $get('type') === 'paid'),
            Textarea::make('description')->label('Deskripsi')->maxLength(2200)->columnSpanFull(),
            TagsInput::make('benefits')->label('Benefit')->nestedRecursiveRules(['string', 'max:180']),
            TagsInput::make('requirements')->label('Persyaratan')->nestedRecursiveRules(['string', 'max:180']),
            Toggle::make('allow_ilb')->label('Posting oleh ILB Media')->default(true)->live(),
            Toggle::make('allow_invite')->label('Terima undangan dari pelanggan')->default(true)
                ->accepted(fn ($get) => ! $get('allow_ilb'))->validationMessages(['accepted' => 'Aktifkan minimal satu metode publikasi.']),
            Fields::integer('max_tags', 'Jumlah akun yang ditag (0 untuk nonaktif)', 20, 0)->required()->default(5),
            Fields::integer('max_collaborators', 'Jumlah kolaborator (0 untuk nonaktif)', 20, 0)->required()->default(2),
            Fields::integer('max_posters', 'Maksimum gambar per konten', 20, 1)->required()->default(1),
            Fields::integer('publication_count', 'Jumlah publikasi', 20, 1)->required()->default(1),
            Toggle::make('allow_schedule_request')->label('Izinkan permintaan jadwal'),
            Toggle::make('requires_verification')->label('Verifikasi paket berbayar'),
            Toggle::make('includes_insight')->label('Termasuk insight')->live(),
            Fields::integer('insight_due_hours', 'Deadline insight (jam)', 8760, 1)->required()->default(48),
            Fields::integer('insight_reminder_hours', 'Pengingat sebelum tenggat insight (jam)', 168, 0)->required()->default(12),
            TagsInput::make('additional_insight_hours')->label('Tenggat laporan tambahan (jam setelah posting)')
                ->helperText('Contoh: 72 dan 168. Setiap tenggat tambahan harus sesudah tenggat utama.')
                ->rules(['max:8'])->nestedRecursiveRules(['integer', 'min:1', 'max:8760'])
                ->visible(fn ($get) => $get('includes_insight')),
            Fields::integer('max_insight_files', 'Maksimum screenshot per laporan', 20, 1)->required()->default(5),
            Select::make('tax_mode')->label('Mode pajak')->options(['inherit' => 'Ikuti pengaturan umum', 'off' => 'Nonaktif', 'exclusive' => 'Eksklusif', 'inclusive' => 'Inklusif'])->required()->default('inherit'),
            Fields::text('tax_name', 'Nama pajak'),
            Fields::integer('tax_bps', 'Tarif pajak (basis poin, 100 = 1%)', 10000)->required()->default(0),
            Fields::integer('sort_order', 'Urutan', 1000)->required()->default(0),
            Toggle::make('is_featured')->label('Unggulan'),
            Toggle::make('is_active')->label('Aktif'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->stackedOnMobile()->defaultSort('sort_order')->columns([
            TextColumn::make('name')->label('Paket')->searchable()->sortable()->width('42%'),
            TextColumn::make('id')->label('ID'),
            TextColumn::make('type')->label('Jenis')->formatStateUsing(fn (string $state) => match ($state) {
                'paid' => 'Berbayar',
                'free' => 'Gratis',
                'collaboration' => 'Kolaborasi',
                default => $state,
            }),
            TextColumn::make('price')->label('Harga')->formatStateUsing(fn ($state) => Labels::rupiah((int) $state)),
            TextColumn::make('publication_count')->label('Posting'),
            IconColumn::make('is_active')->label('Aktif')->boolean(),
        ])->filters([SelectFilter::make('type')->label('Jenis')->options(['paid' => 'Berbayar', 'free' => 'Free', 'collaboration' => 'Kolaborasi'])])
            ->recordActions([EditAction::make()->mutateDataUsing(fn ($data, $record) => self::normalise($data, $record))->after(fn (Package $record) => Audit::record('package.updated', context: ['id' => $record->id]))]);
    }

    public static function normalise(array $data, ?Package $record = null): array
    {
        if (($data['type'] ?? $record?->type) !== 'paid') {
            $data['price'] = 0;
        }

        if (array_key_exists('additional_insight_hours', $data) || ! ($data['includes_insight'] ?? $record?->includes_insight)) {
            $hours = array_values(array_unique(array_map('intval', $data['additional_insight_hours'] ?? [])));
            sort($hours);
            $primaryDeadline = (int) ($data['insight_due_hours'] ?? $record?->insight_due_hours ?? 48);
            if (! empty($hours) && $hours[0] <= $primaryDeadline) {
                throw ValidationException::withMessages([
                    'mountedActions.0.data.additional_insight_hours' => 'Tenggat tambahan harus sesudah tenggat insight utama.',
                ]);
            }
            $data['additional_insight_hours'] = ($data['includes_insight'] ?? $record?->includes_insight) ? $hours : [];
        }

        return $data;
    }

    public static function getPages(): array
    {
        return ['index' => ListPackages::route('/')];
    }
}
