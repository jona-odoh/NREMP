<?php

namespace App\Enums;

enum SettlementType: string
{
    case Dense = 'dense';
    case Dispersed = 'dispersed';
    case Clustered = 'clustered';
    case Riverside = 'riverside';
    case Linear = 'linear';
    case Island = 'island';

    public function label(): string
    {
        return match ($this) {
            self::Dense => 'Dense',
            self::Dispersed => 'Dispersed',
            self::Clustered => 'Clustered',
            self::Riverside => 'Riverside',
            self::Linear => 'Linear',
            self::Island => 'Island',
        };
    }
}
