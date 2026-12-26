<?php

namespace App\Filament\Resources;

use App\Support\Access;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;

abstract class BaseResource extends Resource
{
    protected static function permissionPrefix(): string
    {
        return Access::prefixFor(static::getModel());
    }

    protected static function permissionFor(string $ability): string
    {
        return static::permissionPrefix() . '.' . $ability;
    }

    protected static function allows(string $ability): bool
    {
        return Access::can(static::permissionFor($ability));
    }

    public static function canViewAny(): bool
    {
        return static::allows('viewAny');
    }

    public static function canView(Model $record): bool
    {
        return static::allows('view');
    }

    public static function canCreate(): bool
    {
        return static::allows('create');
    }

    public static function canEdit(Model $record): bool
    {
        return static::allows('update');
    }

    public static function canDelete(Model $record): bool
    {
        return static::allows('delete');
    }

    public static function canDeleteAny(): bool
    {
        return static::allows('delete');
    }

    public static function canRestore(Model $record): bool
    {
        return static::allows('restore');
    }

    public static function canRestoreAny(): bool
    {
        return static::allows('restore');
    }

    public static function canForceDelete(Model $record): bool
    {
        return static::allows('forceDelete');
    }

    public static function canForceDeleteAny(): bool
    {
        return static::allows('forceDelete');
    }
}
