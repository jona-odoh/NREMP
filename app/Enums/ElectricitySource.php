<?php

namespace App\Enums;

enum ElectricitySource: string
{
    case None = 'none';
    case GridUnreliable = 'grid_unreliable';
    case GridPartial = 'grid_partial';
    case Generator = 'generator';
    case SolarHome = 'solar_home';
    case SolarMiniGrid = 'solar_mini_grid';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::None => 'No Electricity',
            self::GridUnreliable => 'National Grid (Unreliable)',
            self::GridPartial => 'National Grid (Partial)',
            self::Generator => 'Petrol / Diesel Generator',
            self::SolarHome => 'Solar Home System',
            self::SolarMiniGrid => 'Solar Mini-Grid',
            self::Other => 'Other Source',
        };
    }
}
