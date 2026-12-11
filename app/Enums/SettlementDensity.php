<?php

namespace App\Enums;

enum SettlementDensity: string
{
    case Dispersed = 'dispersed';
    case Clustered = 'clustered';
    case Dense = 'dense';
    case Riverside = 'riverside';

    public function label(): string
    {
        return match ($this) {
            self::Dispersed => 'Dispersed',
            self::Clustered => 'Clustered',
            self::Dense => 'Dense',
            self::Riverside => 'Riverside',
        };
    }
}
