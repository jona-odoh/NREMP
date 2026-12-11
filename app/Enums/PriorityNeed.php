<?php

namespace App\Enums;

enum PriorityNeed: string
{
    case Lighting = 'lighting';
    case WaterPumping = 'water_pumping';
    case HealthCentre = 'health_centre';
    case School = 'school';
    case Business = 'business';
    case Farming = 'farming';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Lighting => 'Household & Street Lighting',
            self::WaterPumping => 'Clean Water Pumping',
            self::HealthCentre => 'Primary Health Centre Power',
            self::School => 'School & Education Power',
            self::Business => 'Local Micro-Businesses & Cold Storage',
            self::Farming => 'Agricultural Processing & Irrigation',
            self::Other => 'Other Community Need',
        };
    }
}
