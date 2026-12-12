<?php

namespace App\Notifications;

use App\Support\Money;

class RecommendationReadyNotification extends RempNotification
{
    public function __construct(
        public readonly int $recommendationId,
        public readonly string $communityName,
        public readonly string $solutionLabel,
        public readonly float $grandTotalNgn,
    ) {}

    public function preferenceKey(): string
    {
        return 'recommendation_ready';
    }

    public function title(): string
    {
        return "Recommendation Ready: {$this->communityName}";
    }

    public function body(): string
    {
        return "{$this->communityName} — {$this->solutionLabel} recommended, CAPEX ".Money::formatNaira($this->grandTotalNgn).'.';
    }

    public function actionUrl(): string
    {
        return "/recommendations/{$this->recommendationId}";
    }
}
