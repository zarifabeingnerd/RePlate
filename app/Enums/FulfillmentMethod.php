<?php

namespace App\Enums;

enum FulfillmentMethod: string
{
    use HasLabels;

    case SelfPickup = 'self_pickup';
    case RiderDelivery = 'rider_delivery';

    public function label(): string
    {
        return match ($this) {
            self::SelfPickup => 'Recipient picks up',
            self::RiderDelivery => 'Rider delivery',
        };
    }
}
