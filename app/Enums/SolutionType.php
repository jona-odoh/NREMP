<?php

namespace App\Enums;

enum SolutionType: string
{
    case SolarHomeSystem = 'solar_home_system';
    case SolarHybridMiniGrid = 'solar_hybrid_mini_grid';
    case InstitutionalSolar = 'institutional_solar';
    case SolarWaterPumping = 'solar_water_pumping';
    case ProductiveUseSolar = 'productive_use_solar';
    case GridExtensionAssessment = 'grid_extension_assessment';

    public function label(): string
    {
        return match ($this) {
            self::SolarHomeSystem => 'Solar Home System (SHS)',
            self::SolarHybridMiniGrid => 'Solar Hybrid Mini-Grid',
            self::InstitutionalSolar => 'Institutional Solar',
            self::SolarWaterPumping => 'Solar Water Pumping',
            self::ProductiveUseSolar => 'Productive-Use Solar',
            self::GridExtensionAssessment => 'Grid Extension Assessment',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::SolarHybridMiniGrid => 'bg-power-800 text-white',
            self::SolarHomeSystem => 'bg-sun-500 text-night-900',
            self::InstitutionalSolar => 'bg-sky text-white',
            self::SolarWaterPumping => 'bg-sky/10 text-sky',
            self::ProductiveUseSolar => 'bg-power-100 text-power-700',
            self::GridExtensionAssessment => 'bg-night-900 text-white',
        };
    }
}
