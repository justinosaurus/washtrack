<?php

namespace App\Enums;

enum QueueStage: string
{
    case Washing = 'washing';
    case Drying = 'drying';
    case Folding = 'folding';

    public function label(): string
    {
        return match ($this) {
            self::Washing => 'Washing',
            self::Drying => 'Drying',
            self::Folding => 'Folding',
        };
    }

    public function shortCode(): string
    {
        return match ($this) {
            self::Washing => 'W',
            self::Drying => 'D',
            self::Folding => 'F',
        };
    }

    public function next(): ?self
    {
        return match ($this) {
            self::Washing => self::Drying,
            self::Drying => self::Folding,
            self::Folding => null,
        };
    }

    public function toOrderStatus(): OrderStatus
    {
        return match ($this) {
            self::Washing => OrderStatus::Washing,
            self::Drying => OrderStatus::Drying,
            self::Folding => OrderStatus::Folding,
        };
    }
}
