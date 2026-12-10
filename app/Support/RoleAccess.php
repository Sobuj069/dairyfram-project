<?php

namespace App\Support;

use App\Models\User;

class RoleAccess
{
    public const LIVESTOCK = ['admin', 'manager', 'worker'];

    public const INVENTORY_FEED = ['admin', 'manager', 'accountant', 'worker'];

    public const HEALTH = ['admin', 'manager', 'worker'];

    public const BREEDING_PRODUCTION = ['admin', 'manager', 'worker'];

    public const FINANCE = ['admin', 'manager', 'accountant'];

    public const HR = ['admin', 'manager', 'accountant'];

    public const REPORTS = ['admin', 'manager', 'accountant'];

    public const SETUP = ['admin', 'manager'];

    public const ADMIN_ONLY = ['admin'];

    /**
     * @param  array<int, string>  $roles
     */
    public static function allows(array $roles): bool
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        return $user->hasAnyRole($roles);
    }
}
