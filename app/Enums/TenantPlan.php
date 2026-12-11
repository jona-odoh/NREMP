<?php

namespace App\Enums;

enum TenantPlan: string
{
    case Federal = 'federal';
    case State = 'state';
    case Partner = 'partner';

    public function label(): string
    {
        return match ($this) {
            self::Federal => 'Federal',
            self::State => 'State Government',
            self::Partner => 'Development Partner',
        };
    }
}
