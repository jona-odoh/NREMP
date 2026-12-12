<?php

namespace App\Notifications;

class SubscriptionExpiringNotification extends RempNotification
{
    public function __construct(
        public readonly string $planName,
        public readonly int $daysLeft,
    ) {}

    public function preferenceKey(): string
    {
        return 'subscription_expiring';
    }

    public function title(): string
    {
        return "Subscription Expiring in {$this->daysLeft} Day(s)";
    }

    public function body(): string
    {
        return "Your {$this->planName} expires in {$this->daysLeft} day(s) — renew to avoid interruption.";
    }

    public function actionUrl(): string
    {
        return '/billing';
    }

    public function actionLabel(): string
    {
        return 'Renew Subscription';
    }
}
