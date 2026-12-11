<?php

namespace App\Enums;

enum VerificationAction: string
{
    case Verified = 'verified';
    case Rejected = 'rejected';
    case RequestedChanges = 'requested_changes';
    case Assigned = 'assigned';
    case Reassigned = 'reassigned';

    public function label(): string
    {
        return match ($this) {
            self::Verified => 'Verified',
            self::Rejected => 'Rejected',
            self::RequestedChanges => 'Requested Changes',
            self::Assigned => 'Assigned',
            self::Reassigned => 'Reassigned',
        };
    }
}
