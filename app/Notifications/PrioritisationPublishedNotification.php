<?php

namespace App\Notifications;

class PrioritisationPublishedNotification extends RempNotification
{
    public function __construct(
        public readonly int $runId,
        public readonly string $runName,
        public readonly int $communitiesCount,
        public readonly string $topCommunity,
    ) {}

    public function preferenceKey(): string
    {
        return 'prioritisation_published';
    }

    public function title(): string
    {
        return "Prioritisation Published: {$this->runName}";
    }

    public function body(): string
    {
        return "{$this->runName} published — {$this->communitiesCount} communities ranked, Top: {$this->topCommunity}.";
    }

    public function actionUrl(): string
    {
        return "/prioritisation/{$this->runId}";
    }
}
