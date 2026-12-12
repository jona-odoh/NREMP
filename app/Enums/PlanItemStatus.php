<?php

namespace App\Enums;

enum PlanItemStatus: string
{
    case Planned = 'planned';
    case Funded = 'funded';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Deferred = 'deferred';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Planned',
            self::Funded => 'Funded',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
            self::Deferred => 'Deferred',
        };
    }
}
