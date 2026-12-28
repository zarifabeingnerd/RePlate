<?php

namespace App\Enums;

enum QuantityUnit: string
{
    use HasLabels;

    case Servings = 'servings';
    case Kg = 'kg';
    case Items = 'items';

    public function label(): string
    {
        return match ($this) {
            self::Servings => 'Servings / meals',
            self::Kg => 'Kilograms',
            self::Items => 'Items / packs',
        };
    }
}
