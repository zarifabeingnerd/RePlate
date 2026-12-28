<?php

namespace App\Enums;

enum ClaimStatus: string
{
    use HasLabels;

    case Pending = 'pending';
    case Allocated = 'allocated';
    case PartiallyAllocated = 'partially_allocated';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for allocation',
            self::Allocated => 'Allocated',
            self::PartiallyAllocated => 'Partially allocated',
            self::Rejected => 'Not allocated',
            self::Cancelled => 'Cancelled',
            self::Expired => 'Expired',
        };
    }
}
