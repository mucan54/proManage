<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

trait UserScoped
{
    // Whether the global user scope should be applied
    public static bool $userScope = false;

    // Called automatically by Laravel
    protected static function bootUserScoped()
    {
        static::addGlobalScope('userScoped', function (Builder $builder) {
            // Only add if enabled and there's a user logged in
            if (static::$userScope && auth()->check()) {
                $column = static::$userFilterColumn ?? 'user_id';
                $builder->where($column, auth()->id());
            }
        });
    }

    // Allow disabling scope for current model
    public static function withoutUserScope()
    {
        return static::withoutGlobalScope('userScoped');
    }

    // (Optional) Apply scope for specific user id
    public static function forUser($userId)
    {
        $column = static::$userFilterColumn ?? 'user_id';
        return static::where($column, $userId);
    }
}
