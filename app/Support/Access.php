<?php

namespace App\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Access
{
    public static function can(string $permission, ?Authenticatable $user = null): bool
    {
        $user ??= auth()->user();

        return $user ? $user->checkPermissionTo($permission) : false;
    }

    /**
     * @param  list<string>  $permissions
     */
    public static function canAny(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (static::can($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $permissions
     */
    public static function canAll(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (! static::can($permission)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public static function prefixFor(string $modelClass): string
    {
        return Str::kebab(class_basename($modelClass));
    }
}
