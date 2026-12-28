<?php

namespace App\Enums;

enum TaskStatus: string
{
    use HasLabels;

    case Open = 'open';
    case Accepted = 'accepted';
    case PickedUp = 'picked_up';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Accepted => 'Accepted',
            self::PickedUp => 'Picked up',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }
}
