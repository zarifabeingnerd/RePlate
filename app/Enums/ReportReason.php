<?php

namespace App\Enums;

enum ReportReason: string
{
    use HasLabels;

    case FoodSafety = 'food_safety';
    case NoShow = 'no_show';
    case Misrepresentation = 'misrepresentation';
    case Fraud = 'fraud';
    case Harassment = 'harassment';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::FoodSafety => 'Food safety concern',
            self::NoShow => 'No-show / missed pickup',
            self::Misrepresentation => 'Food not as described',
            self::Fraud => 'Fraud or resale',
            self::Harassment => 'Harassment / abuse',
            self::Other => 'Other',
        };
    }
}
