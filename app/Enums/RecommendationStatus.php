<?php

namespace App\Enums;

enum RecommendationStatus: string
{
    case Draft = 'draft';
    case Generated = 'generated';
    case Approved = 'approved';
    case Superseded = 'superseded';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Generated => 'Generated',
            self::Approved => 'Approved',
            self::Superseded => 'Superseded',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Draft => 'unverified',
            self::Generated => 'sky',
            self::Approved => 'power',
            self::Superseded => 'neutral',
        };
    }
}
