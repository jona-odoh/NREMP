<?php

namespace App\Enums;

enum CostUnit: string
{
    case PerKw = 'per_kw';
    case PerKwhBattery = 'per_kwh_battery';
    case PerHousehold = 'per_household';
    case PerUnit = 'per_unit';
    case LumpSum = 'lump_sum';

    public function label(): string
    {
        return match ($this) {
            self::PerKw => 'per kW',
            self::PerKwhBattery => 'per kWh battery',
            self::PerHousehold => 'per household',
            self::PerUnit => 'per unit',
            self::LumpSum => 'lump sum',
        };
    }
}
