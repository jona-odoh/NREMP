<?php

namespace App\Enums;

enum VisitStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Submitted',
            self::Verified => 'Verified',
            self::Rejected => 'Rejected',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Draft => 'unverified',
            self::Submitted => 'sky',
            self::Verified => 'power',
            self::Rejected => 'danger',
        };
    }
}
