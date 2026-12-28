<?php

namespace App\Enums;

enum OrganizationType: string
{
    use HasLabels;

    case Restaurant = 'restaurant';
    case Grocery = 'grocery';
    case Caterer = 'caterer';
    case Household = 'household';
    case Ngo = 'ngo';
    case Shelter = 'shelter';
    case Individual = 'individual';

    public function label(): string
    {
        return match ($this) {
            self::Restaurant => 'Restaurant',
            self::Grocery => 'Grocery store',
            self::Caterer => 'Caterer',
            self::Household => 'Household',
            self::Ngo => 'NGO',
            self::Shelter => 'Shelter',
            self::Individual => 'Individual',
        };
    }
}
