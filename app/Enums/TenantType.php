<?php

namespace App\Enums;

enum TenantType: string
{
    case Platform = 'platform';
    case Federal = 'federal';
    case State = 'state';
    case Lga = 'lga';
    case Partner = 'partner';

    public function label(): string
    {
        return match ($this) {
            self::Platform => 'Platform',
            self::Federal => 'Federal',
            self::State => 'State',
            self::Lga => 'LGA',
            self::Partner => 'Partner',
        };
    }
}
