<?php

namespace App\Enums;

enum StorageCondition: string
{
    use HasLabels;

    case Ambient = 'ambient';
    case Refrigerated = 'refrigerated';
    case Frozen = 'frozen';
    case Hot = 'hot';

    public function label(): string
    {
        return match ($this) {
            self::Ambient => 'Room temperature',
            self::Refrigerated => 'Refrigerated (0–5 °C)',
            self::Frozen => 'Frozen (≤ −18 °C)',
            self::Hot => 'Keep hot (≥ 63 °C)',
        };
    }
}
