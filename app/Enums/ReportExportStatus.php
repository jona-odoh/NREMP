<?php

namespace App\Enums;

enum ReportExportStatus: string
{
    case Queued = 'queued';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Queued',
            self::Completed => 'Completed',
            self::Failed => 'Failed',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Queued => 'warning',
            self::Completed => 'power',
            self::Failed => 'danger',
        };
    }
}
