<?php

namespace App\Notifications;

class InviteUserNotification extends RempNotification
{
    public function __construct(
        public readonly string $tenantName,
        public readonly string $roleName,
        public readonly string $signedInviteUrl,
    ) {}

    public function preferenceKey(): string
    {
        return 'invite_user';
    }

    public function title(): string
    {
        return "Invitation to join {$this->tenantName}";
    }

    public function body(): string
    {
        return "You were invited to join {$this->tenantName} as {$this->roleName} — accept invite within 24 hours.";
    }

    public function actionUrl(): string
    {
        return $this->signedInviteUrl;
    }

    public function actionLabel(): string
    {
        return 'Accept Invitation';
    }
}
