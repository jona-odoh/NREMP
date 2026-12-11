<?php

namespace App\Enums;

enum FrdLevel: string
{
    case Critical = 'critical';
    case High = 'high';
    case Moderate = 'moderate';
    case Low = 'low';
    case Unassessed = 'unassessed';

    public function label(): string
    {
        return match ($this) {
            self::Critical => 'Critical Need',
            self::High => 'High Need',
            self::Moderate => 'Moderate Need',
            self::Low => 'Low Need',
            self::Unassessed => 'Unassessed',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Critical => '#E63946',
            self::High => '#F5A623',
            self::Moderate => '#FFC93C',
            self::Low => '#2ECC71',
            self::Unassessed => '#94A3B8',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Critical => 'critical',
            self::High => 'high',
            self::Moderate => 'moderate',
            self::Low => 'low',
            self::Unassessed => 'neutral',
        };
    }
}
