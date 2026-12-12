<?php

namespace App\Notifications;

use App\Support\Money;

class PaymentSuccessNotification extends RempNotification
{
    public function __construct(
        public readonly float $amountNgn,
        public readonly string $planName,
        public readonly string $activeUntil,
        public readonly string $reference,
    ) {}

    public function preferenceKey(): string
    {
        return 'payment_success';
    }

    public function title(): string
    {
        return "Payment Received ({$this->reference})";
    }

    public function body(): string
    {
        return 'Payment of '.Money::formatNaira($this->amountNgn)." received — {$this->planName} active until {$this->activeUntil}. Receipt: {$this->reference}.";
    }

    public function actionUrl(): string
    {
        return '/billing';
    }
}
