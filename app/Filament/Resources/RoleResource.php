<?php

namespace App\Filament\Resources;

use App\Filament\Support\Access;
use App\Filament\Support\Fields;
use App\Models\Role;
use App\Services\Accounts;
use App\Services\Audit;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class RoleResource extends Resource
{
    use Access;

    protected const PERMISSION = 'accounts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $model = Role::class;

    protected static ?string $navigationLabel = 'Role dan izin';

    protected static ?string $pluralModelLabel = 'Role dan izin';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    public static function canAccess(): bool
    {
        return auth()->user()?->active === true && auth()->user()->role?->name === 'Super Admin';
    }

    public static function canEdit(Model $record): bool
    {
        return self::canAccess() && $record->name !== 'Super Admin';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Fields::text('name', 'Nama role')->unique(ignoreRecord: true)->rule(Rule::notIn(['Super Admin']))->required(),
            CheckboxList::make('permissions')->label('Akses modul')->options(Accounts::PERMISSIONS)->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->stackedOnMobile()->columns([
            TextColumn::make('name')->label('Nama')->searchable(), TextColumn::make('permissions')->label('Akses')->badge(),
        ])->headerActions([CreateAction::make()->authorize(fn () => self::canAccess())->after(fn (Role $record) => Audit::record('role.created', context: ['id' => $record->id]))])
            ->recordActions([EditAction::make()->authorize(fn (Role $record) => self::canEdit($record))->after(fn (Role $record) => Audit::record('role.updated', context: ['id' => $record->id]))]);
    }

    public static function getPages(): array
    {
        return ['index' => ListRoles::route('/')];
    }
}
