<?php

namespace App\Enums;

enum PrioritisationScope: string
{
    case State = 'state';
    case National = 'national';
    case Lga = 'lga';

    public function label(): string
    {
        return match ($this) {
            self::State => 'State',
            self::National => 'National',
            self::Lga => 'LGA',
        };
    }
}
