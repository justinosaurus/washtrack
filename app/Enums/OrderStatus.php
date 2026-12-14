<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Washing = 'washing';
    case Drying = 'drying';
    case Folding = 'folding';
    case ReadyForPickup = 'ready_for_pickup';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting (Washing)',
            self::Washing => 'Washing',
            self::Drying => 'Drying',
            self::Folding => 'Folding',
            self::ReadyForPickup => 'Ready for Pickup',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'badge-status-waiting',
            self::Washing, self::Drying, self::Folding => 'badge-status-processing',
            self::ReadyForPickup => 'badge-status-ready',
            self::Completed => 'badge-status-completed',
            self::Cancelled => 'badge-status-cancelled',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled], true);
    }

    public function isProcessingStage(): bool
    {
        return in_array($this, [self::Washing, self::Drying, self::Folding], true);
    }
}
