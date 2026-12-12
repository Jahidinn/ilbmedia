<?php

namespace App\Filament\Pages;

use App\Filament\Support\Access;
use App\Filament\Support\Fields;
use App\Models\Role;
use App\Models\User;
use App\Services\Accounts;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class Administrators extends Page implements HasTable
{
    use Access, InteractsWithTable;

    protected const PERMISSION = 'accounts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $title = 'Akun admin';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected string $view = 'filament.table';

    public function table(Table $table): Table
    {
        return $table->query(User::query()->with('role'))->stackedOnMobile()->columns([
            TextColumn::make('name')->label('Nama')->searchable(),
            TextColumn::make('email')->label('Email')->searchable(),
            TextColumn::make('role.name')->label('Role'),
            IconColumn::make('active')->label('Aktif')->boolean(),
        ])->headerActions([
            CreateAction::make()->label('Tambah admin')->model(User::class)->schema($this->fields(true))
                ->using(fn (array $data) => app(Accounts::class)->save(new User, $data)),
            Action::make('logoutOthers')->label('Akhiri sesi lain')->schema([
                Fields::text('password', 'Password saat ini')->password()->required()->rule('current_password'),
            ])->action(function (array $data) {
                self::authorise();
                Auth::logoutOtherDevices($data['password']);
                Notification::make()->title('Sesi di perangkat lain telah dicabut')->success()->send();
            }),
        ])->recordActions([
            EditAction::make()->visible(fn (User $record) => auth()->user()->role?->name === 'Super Admin' || $record->role?->name !== 'Super Admin')
                ->schema($this->fields(false))->mutateRecordDataUsing(fn ($data) => array_diff_key($data, ['password' => true]))
                ->using(fn (User $record, array $data) => app(Accounts::class)->save($record, $data)),
        ]);
    }

    private function fields(bool $create): array
    {
        return [
            Fields::text('name', 'Nama')->required(),
            Fields::text('email', 'Email')->required()->email()->unique(table: User::class, ignoreRecord: true),
            Fields::text('password', 'Password baru', 100)->password()->dehydrated(fn ($state) => filled($state))->required($create)->rule(Password::min(12)),
            Select::make('role_id')->label('Role')->options(fn () => Role::query()->where('name', '!=', 'Super Admin')->orWhere(fn ($q) => $q->where('name', 'Super Admin')->when(auth()->user()->role?->name !== 'Super Admin', fn ($denied) => $denied->whereRaw('1 = 0')))->pluck('name', 'id'))->required(),
            Toggle::make('active')->label('Aktif')->default(true),
        ];
    }
}
