<?php

namespace App\Enums;

enum OrderPriority: string
{
    case Normal = 'normal';
    case Express = 'express';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Express => 'Express',
        };
    }

    public function shortCode(): string
    {
        return match ($this) {
            self::Normal => 'N',
            self::Express => 'E',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Normal => 'badge-priority-normal',
            self::Express => 'badge-priority-express',
        };
    }
}
