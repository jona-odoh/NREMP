<?php

namespace App\Enums;

enum ApplianceCategory: string
{
    case Lighting = 'lighting';
    case Cooling = 'cooling';
    case Entertainment = 'entertainment';
    case Productive = 'productive';
    case Health = 'health';
    case Education = 'education';
    case Water = 'water';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Lighting => 'Lighting',
            self::Cooling => 'Cooling',
            self::Entertainment => 'Entertainment & Comms',
            self::Productive => 'Productive Use',
            self::Health => 'Health Facility',
            self::Education => 'Education',
            self::Water => 'Water Pumping',
            self::Other => 'Other',
        };
    }
}
