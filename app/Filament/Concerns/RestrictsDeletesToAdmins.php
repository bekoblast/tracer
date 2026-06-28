<?php

namespace App\Filament\Concerns;

/**
 * Restricts every destructive resource action to administrators.
 * Operators can create and edit records, but never hard-delete them.
 */
trait RestrictsDeletesToAdmins
{
    protected static function userIsAdmin(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canDelete($record): bool
    {
        return static::userIsAdmin();
    }

    public static function canDeleteAny(): bool
    {
        return static::userIsAdmin();
    }

    public static function canForceDelete($record): bool
    {
        return static::userIsAdmin();
    }

    public static function canForceDeleteAny(): bool
    {
        return static::userIsAdmin();
    }

    public static function canRestore($record): bool
    {
        return static::userIsAdmin();
    }

    public static function canRestoreAny(): bool
    {
        return static::userIsAdmin();
    }
}
