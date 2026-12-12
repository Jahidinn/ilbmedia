<?php

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Model;

trait Access
{
    public static function canAccess(): bool
    {
        return auth()->user()?->canDo(static::PERMISSION) === true;
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canView(Model $record): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return static::canAccess();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canAccess();
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function authorise(): void
    {
        abort_unless(static::canAccess(), 403);
    }
}
