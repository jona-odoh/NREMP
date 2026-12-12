<?php

namespace App\Notifications;

class ReportVerifiedNotification extends RempNotification
{
    public function __construct(
        public readonly string $trackingCode,
        public readonly string $status,
        public readonly ?string $note = null,
    ) {}

    public function preferenceKey(): string
    {
        return 'report_verified';
    }

    public function title(): string
    {
        return "Report {$this->trackingCode} Updated";
    }

    public function body(): string
    {
        $verb = $this->status === 'verified' ? 'was verified' : 'needs more info';
        $suffix = $this->note ? " Note: {$this->note}" : '';

        return "Your report {$this->trackingCode} {$verb}.{$suffix}";
    }

    public function actionUrl(): string
    {
        return "/track/{$this->trackingCode}";
    }

    public function actionLabel(): string
    {
        return 'Track Report';
    }
}
