<?php

namespace App\Enums;

enum DraftSyncStatus: string
{
    case Local = 'local';
    case Synced = 'synced';
    case Conflict = 'conflict';

    public function label(): string
    {
        return match ($this) {
            self::Local => 'Pending Sync',
            self::Synced => 'Synced',
            self::Conflict => 'Conflict',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Local => 'warning',
            self::Synced => 'success',
            self::Conflict => 'danger',
        };
    }
}
