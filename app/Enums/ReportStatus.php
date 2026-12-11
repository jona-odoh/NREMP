<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Duplicate = 'duplicate';
    case Assessed = 'assessed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending Review',
            self::Verified => 'Verified',
            self::Rejected => 'Rejected',
            self::Duplicate => 'Duplicate',
            self::Assessed => 'Assessed',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Verified => 'power',
            self::Rejected => 'danger',
            self::Duplicate => 'neutral',
            self::Assessed => 'sky',
        };
    }
}
