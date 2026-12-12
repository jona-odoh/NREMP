<?php

namespace App\Notifications;

class SubscriptionExpiredNotification extends RempNotification
{
    public function __construct(
        public readonly string $tenantName,
        public readonly string $planName,
    ) {}

    public function preferenceKey(): string
    {
        return 'subscription_expired';
    }

    public function title(): string
    {
        return "Subscription Expired: {$this->tenantName}";
    }

    public function body(): string
    {
        return "Your {$this->planName} subscription for {$this->tenantName} has expired — workspace is now behind the billing paywall.";
    }

    public function actionUrl(): string
    {
        return '/billing';
    }

    public function actionLabel(): string
    {
        return 'Restore Access';
    }
}
