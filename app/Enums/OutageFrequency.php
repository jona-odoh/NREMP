<?php

namespace App\Enums;

enum OutageFrequency: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Rarely = 'rarely';
    case Never = 'never';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Daily',
            self::Weekly => 'Weekly',
            self::Rarely => 'Rarely',
            self::Never => 'Never',
        };
    }
}
