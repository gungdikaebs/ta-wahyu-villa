<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Owner = 'owner';
    case User = 'user';

    /**
     * Get the human-readable label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Owner => 'Pemilik',
            self::User => 'User',
        };
    }

    /**
     * Get the default dashboard route for the role.
     */
    public function dashboardRouteName(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Owner => 'owner.dashboard',
            self::User => 'dashboard',
        };
    }
}
