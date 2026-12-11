<?php

namespace App\Enums;

enum InstitutionType: string
{
    case School = 'school';
    case HealthCentre = 'health_centre';
    case WaterPump = 'water_pump';
    case Market = 'market';
    case Religious = 'religious';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::School => 'School',
            self::HealthCentre => 'Primary Health Centre',
            self::WaterPump => 'Community Water Pump',
            self::Market => 'Market / Trading Post',
            self::Religious => 'Religious Facility',
            self::Admin => 'Administrative / Civic Office',
        };
    }
}
