<?php

namespace App\Enums;

enum AllocationStatus: string
{
    use HasLabels;

    case AwaitingPickup = 'awaiting_pickup';
    case AwaitingRider = 'awaiting_rider';
    case RiderAssigned = 'rider_assigned';
    case InTransit = 'in_transit';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPickup => 'Awaiting pickup',
            self::AwaitingRider => 'Waiting for a rider',
            self::RiderAssigned => 'Rider assigned',
            self::InTransit => 'In transit',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::Failed => 'Failed / no-show',
        };
    }
}
