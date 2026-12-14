<?php

namespace App\Enums;

enum ExpressPremiumType: string
{
    case Percentage = 'percentage';
    case Fixed = 'fixed';
    case PerKg = 'per_kg';

    public function label(): string
    {
        return match ($this) {
            self::Percentage => 'Percentage (%) of Base Amount',
            self::Fixed => 'Fixed Flat Fee per Order',
            self::PerKg => 'Additional Rate per Kilogram',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Percentage => 'Percentage',
            self::Fixed => 'Flat Fee',
            self::PerKg => 'Per kg',
        };
    }

    public function calculateAmount(float $baseSubtotal, float $weightKg, float $rate): float
    {
        if ($rate <= 0) {
            return 0.0;
        }

        return match ($this) {
            self::Percentage => round($baseSubtotal * ($rate / 100), 2),
            self::Fixed => round($rate, 2),
            self::PerKg => round($weightKg * $rate, 2),
        };
    }

    public function formatBadge(float $rate, string $currency): string
    {
        if ($rate <= 0) {
            return 'No Extra Fee';
        }

        return match ($this) {
            self::Percentage => '+'.rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.').'%',
            self::Fixed => "+{$currency}".number_format($rate, 2).' flat',
            self::PerKg => "+{$currency}".number_format($rate, 2).'/kg',
        };
    }
}
