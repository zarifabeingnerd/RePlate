<?php

namespace App\Enums;

enum OtpPurpose: string
{
    use HasLabels;

    case SelfPickup = 'self_pickup';
    case RiderPickup = 'rider_pickup';
    case RiderDelivery = 'rider_delivery';

    public function label(): string
    {
        return match ($this) {
            self::SelfPickup => 'Recipient self-pickup',
            self::RiderPickup => 'Rider pickup from donor',
            self::RiderDelivery => 'Rider delivery to recipient',
        };
    }
}
