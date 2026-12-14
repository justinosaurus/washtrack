<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrator = 'administrator';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrator',
            self::Staff => 'Staff',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Administrator => 'bg-dark text-white',
            self::Staff => 'bg-info text-dark',
        };
    }
}
