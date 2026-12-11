<?php

namespace App\Enums;

enum AccessRoadType: string
{
    case Good = 'good';
    case Seasonal = 'seasonal';
    case Poor = 'poor';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Good => 'Good (All-Season)',
            self::Seasonal => 'Seasonal',
            self::Poor => 'Poor',
            self::None => 'No Access Road',
        };
    }
}
