<?php

namespace App\Enums;

enum AssessmentStatus: string
{
    case Draft = 'draft';
    case Calculated = 'calculated';
    case Approved = 'approved';
    case Superseded = 'superseded';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Calculated => 'Calculated',
            self::Approved => 'Approved',
            self::Superseded => 'Superseded',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Draft => 'unverified',
            self::Calculated => 'sky',
            self::Approved => 'power',
            self::Superseded => 'neutral',
        };
    }
}
