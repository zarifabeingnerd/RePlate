<?php

namespace App\Enums;

enum ListingStatus: string
{
    use HasLabels;

    case Available = 'available';
    case PartiallyAllocated = 'partially_allocated';
    case Allocated = 'allocated';
    case Completed = 'completed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Disputed = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::PartiallyAllocated => 'Partially allocated',
            self::Allocated => 'Fully allocated',
            self::Completed => 'Completed',
            self::Expired => 'Expired',
            self::Cancelled => 'Cancelled',
            self::Disputed => 'Disputed',
        };
    }
}
