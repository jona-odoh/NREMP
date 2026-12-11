<?php

namespace App\Enums;

enum TerrainType: string
{
    case Flat = 'flat';
    case Hilly = 'hilly';
    case Riverine = 'riverine';
    case Forest = 'forest';
    case Rocky = 'rocky';

    public function label(): string
    {
        return match ($this) {
            self::Flat => 'Flat',
            self::Hilly => 'Hilly',
            self::Riverine => 'Riverine',
            self::Forest => 'Forest',
            self::Rocky => 'Rocky',
        };
    }
}
