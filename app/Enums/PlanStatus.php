<?php

namespace App\Enums;

enum PlanStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Approved => 'Approved',
            self::Published => 'Published',
            self::Archived => 'Archived',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::Approved => 'sky',
            self::Published => 'power',
            self::Archived => 'neutral',
        };
    }
}
