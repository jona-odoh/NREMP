<?php

namespace App\Enums;

enum FundingSource: string
{
    case Government = 'government';
    case Donor = 'donor';
    case Private = 'private';
    case Blended = 'blended';
    case Tbd = 'TBD';

    public function label(): string
    {
        return match ($this) {
            self::Government => 'Government Budget',
            self::Donor => 'Development Partner / Donor',
            self::Private => 'Private Developer (PPP)',
            self::Blended => 'Blended Finance',
            self::Tbd => 'To Be Determined',
        };
    }
}
