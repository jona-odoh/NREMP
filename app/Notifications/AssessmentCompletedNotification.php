<?php

namespace App\Notifications;

class AssessmentCompletedNotification extends RempNotification
{
    public function __construct(
        public readonly int $assessmentId,
        public readonly string $communityName,
        public readonly float $frdScore,
        public readonly string $frdLevel,
        public readonly float $demandKw,
    ) {}

    public function preferenceKey(): string
    {
        return 'assessment_completed';
    }

    public function title(): string
    {
        return "Assessment Complete: {$this->communityName}";
    }

    public function body(): string
    {
        return sprintf(
            '%s assessment complete — FRD %.1f (%s), Demand %.1f kW.',
            $this->communityName,
            $this->frdScore,
            strtoupper($this->frdLevel),
            $this->demandKw,
        );
    }

    public function actionUrl(): string
    {
        return "/assessments/{$this->assessmentId}";
    }
}
