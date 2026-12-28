<?php

namespace App\Enums;

enum RecurrenceFrequency: string
{
    use HasLabels;

    case Daily = 'daily';
    case Weekly = 'weekly';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Daily',
            self::Weekly => 'Weekly',
        };
    }
}
