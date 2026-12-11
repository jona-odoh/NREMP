<?php

namespace App\Enums;

enum SecurityStatus: string
{
    case Safe = 'safe';
    case Caution = 'caution';
    case Restricted = 'restricted';

    public function label(): string
    {
        return match ($this) {
            self::Safe => 'Safe',
            self::Caution => 'Caution',
            self::Restricted => 'Restricted',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Safe => 'success',
            self::Caution => 'warning',
            self::Restricted => 'danger',
        };
    }
}
