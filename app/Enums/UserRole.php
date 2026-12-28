<?php

namespace App\Enums;

enum UserRole: string
{
    use HasLabels;

    case Donor = 'donor';
    case Recipient = 'recipient';
    case Rider = 'rider';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Donor => 'Donor',
            self::Recipient => 'Recipient',
            self::Rider => 'Rider / Volunteer',
            self::Admin => 'Administrator',
        };
    }
}
