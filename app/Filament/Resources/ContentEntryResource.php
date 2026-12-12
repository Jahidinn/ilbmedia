<?php

namespace App\Filament\Resources;

use App\Filament\Support\Access;
use App\Filament\Support\Fields;
use App\Models\ContentEntry;
use App\Services\Audit;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;

class ContentEntryResource extends Resource
{
    use Access;

    protected const PERMISSION = 'website';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?string $model = ContentEntry::class;

    protected static ?string $slug = 'content';

    protected static ?string $navigationLabel = 'Konten website';

    protected static ?string $pluralModelLabel = 'Konten website';

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    public const TYPES = ['help' => 'Panduan pengguna', 'faq' => 'FAQ', 'showcase' => 'Showcase', 'proof' => 'Statistik atau testimoni aktual', 'terms' => 'Syarat dan ketentuan', 'privacy' => 'Kebijakan privasi', 'admin_guide' => 'Panduan admin'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('kind')->label('Jenis konten')->options(self::TYPES)->required(),
            Fields::text('title', 'Judul')->required(),
            Fields::text('slug', 'Slug')->alphaDash()->required()->rule(fn ($get, ?ContentEntry $record) => Rule::unique('content_entries')->where('kind', $get('kind'))->ignore($record?->id)),
            Fields::text('category', 'Kategori'),
            Textarea::make('body')->label('Isi')->rows(9)->maxLength(30000)->columnSpanFull(),
            Fields::image('image', 'Gambar'),
            Fields::text('url', 'Tautan', 500)->rule('url:https'),
            Fields::integer('sort_order', 'Urutan', 1000)->default(0)->required(),
            Toggle::make('published')->label('Terbitkan'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->stackedOnMobile()->columns([
            TextColumn::make('title')->label('Judul')->searchable()->sortable(),
            TextColumn::make('kind')->label('Jenis')->formatStateUsing(fn ($state) => self::TYPES[$state] ?? $state),
            TextColumn::make('category')->label('Kategori')->searchable(),
            IconColumn::make('published')->label('Terbit')->boolean(),
        ])->filters([SelectFilter::make('kind')->label('Jenis')->options(self::TYPES)])
            ->headerActions([CreateAction::make()->after(fn (ContentEntry $record) => Audit::record('content.created', context: ['id' => $record->id]))])
            ->recordActions([EditAction::make()->after(fn (ContentEntry $record) => Audit::record('content.updated', context: ['id' => $record->id]))]);
    }

    public static function getPages(): array
    {
        return ['index' => ListContent::route('/')];
    }
}
