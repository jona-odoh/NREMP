<?php

namespace App\Notifications;

class ReportSubmittedNotification extends RempNotification
{
    public function __construct(
        public readonly int $reportId,
        public readonly string $trackingCode,
        public readonly string $communityName,
        public readonly string $lgaName,
        public readonly string $needType,
    ) {}

    public function preferenceKey(): string
    {
        return 'report_submitted';
    }

    public function title(): string
    {
        return "New Report {$this->trackingCode}";
    }

    public function body(): string
    {
        return "New report {$this->trackingCode} from {$this->communityName}, {$this->lgaName} — {$this->needType}. Verify it.";
    }

    public function actionUrl(): string
    {
        return "/field/reports/{$this->reportId}";
    }

    public function actionLabel(): string
    {
        return 'Review & Verify Report';
    }
}
