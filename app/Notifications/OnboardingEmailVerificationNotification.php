<?php

namespace App\Notifications;

class OnboardingEmailVerificationNotification extends RempNotification
{
    public function __construct(
        public readonly string $tenantName,
        public readonly string $verificationUrl,
    ) {}

    public function preferenceKey(): string
    {
        return 'onboarding_verification';
    }

    public function title(): string
    {
        return "Verify your email for {$this->tenantName}";
    }

    public function body(): string
    {
        return "Welcome to Rural Electrification Decision Support System! Verify your email address to activate your {$this->tenantName} workspace (link expires in 24 hours).";
    }

    public function actionUrl(): string
    {
        return $this->verificationUrl;
    }

    public function actionLabel(): string
    {
        return 'Verify Email Address';
    }
}
