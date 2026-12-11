<?php

namespace App\Enums;

enum ReporterType: string
{
    case Resident = 'resident';
    case CommunityLeader = 'community_leader';
    case Youth = 'youth';
    case WomenGroup = 'women_group';
    case ReligiousLeader = 'religious_leader';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Resident => 'Community Resident',
            self::CommunityLeader => 'Community Leader',
            self::Youth => 'Youth Representative',
            self::WomenGroup => 'Women Group Representative',
            self::ReligiousLeader => 'Religious Leader',
            self::Other => 'Other',
        };
    }
}
