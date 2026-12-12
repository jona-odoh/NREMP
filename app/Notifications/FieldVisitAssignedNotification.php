<?php

namespace App\Notifications;

class FieldVisitAssignedNotification extends RempNotification
{
    public function __construct(
        public readonly int $visitId,
        public readonly string $communityName,
        public readonly string $lgaName,
        public readonly string $dueDate,
    ) {}

    public function preferenceKey(): string
    {
        return 'field_visit_assigned';
    }

    public function title(): string
    {
        return "Field Visit Assigned: {$this->communityName}";
    }

    public function body(): string
    {
        return "You have a new field visit in {$this->communityName}, {$this->lgaName} — due {$this->dueDate}.";
    }

    public function actionUrl(): string
    {
        return "/field/visits/{$this->visitId}";
    }
}
