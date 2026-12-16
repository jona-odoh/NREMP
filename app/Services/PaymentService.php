<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Scopes\TenantScope;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

// Standard billing disabled — pricing is negotiated per client. Do NOT re-enable without approval.
class PaymentService
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
    ) {}

    /**
     * Initiates a Paystack transaction and records a pending Payment.
     *
     * @return array{payment: Payment, authorization_url: string, reference: string}
     */
    public function initiatePaystack(
        Tenant $tenant,
        SubscriptionPlan $plan,
        string $callbackUrl,
        ?string $email = null,
    ): array {
        $reference = 'REMP-PAY-'.strtoupper(Str::random(12));
        $customerEmail = $email ?? $tenant->contact_email;
        $amountKobo = (int) round(((float) $plan->price_ngn) * 100);

        $payment = Payment::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'tenant_subscription_id' => $tenant->subscription_id,
            'reference' => $reference,
            'provider' => 'paystack',
            'amount_ngn' => (float) $plan->price_ngn,
            'currency' => 'NGN',
            'status' => PaymentStatus::Pending,
            'metadata' => [
                'plan_id' => $plan->id,
                'plan_slug' => $plan->slug,
                'customer_email' => $customerEmail,
            ],
        ]);

        $secretKey = (string) config('services.paystack.secret_key', '');
        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$secretKey,
            'Accept' => 'application/json',
        ])->post('https://api.paystack.co/transaction/initialize', [
            'email' => $customerEmail,
            'amount' => $amountKobo,
            'reference' => $reference,
            'callback_url' => $callbackUrl,
            'metadata' => [
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
            ],
        ]);

        if (! $response->successful() || ! $response->json('status')) {
            $payment->update([
                'status' => PaymentStatus::Failed,
                'metadata' => array_merge($payment->metadata ?? [], [
                    'paystack_error' => $response->json('message') ?? 'Paystack initialization failed',
                ]),
            ]);

            throw new RuntimeException((string) ($response->json('message') ?? 'Unable to initialize Paystack payment.'));
        }

        $authUrl = (string) $response->json('data.authorization_url');

        return [
            'payment' => $payment,
            'authorization_url' => $authUrl,
            'reference' => $reference,
        ];
    }

    /**
     * Verifies a Paystack payment reference and activates the tenant subscription on success.
     *
     * @return array{success: bool, payment: ?Payment, subscription: ?TenantSubscription, message: string}
     */
    public function verifyPaystack(string $reference, ?User $actor = null): array
    {
        $payment = Payment::withoutGlobalScope(TenantScope::class)
            ->where('reference', $reference)
            ->first();

        if ($payment === null) {
            return ['success' => false, 'payment' => null, 'subscription' => null, 'message' => 'Payment reference not found.'];
        }

        if ($payment->status === PaymentStatus::Success) {
            return [
                'success' => true,
                'payment' => $payment,
                'subscription' => $payment->subscription,
                'message' => 'Payment already verified.',
            ];
        }

        $secretKey = (string) config('services.paystack.secret_key', '');
        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$secretKey,
            'Accept' => 'application/json',
        ])->get("https://api.paystack.co/transaction/verify/{$reference}");

        if (! $response->successful() || ! $response->json('status') || $response->json('data.status') !== 'success') {
            $payment->update([
                'status' => PaymentStatus::Failed,
                'metadata' => array_merge($payment->metadata ?? [], [
                    'paystack_verify' => $response->json('data') ?? $response->body(),
                ]),
            ]);

            return ['success' => false, 'payment' => $payment, 'subscription' => null, 'message' => 'Payment verification failed.'];
        }

        $planId = (int) ($payment->metadata['plan_id'] ?? 0);
        $plan = SubscriptionPlan::query()->find($planId);
        $tenant = Tenant::query()->findOrFail($payment->tenant_id);

        $subscription = null;
        if ($plan !== null) {
            $subscription = $this->subscriptionService->subscribe($tenant, $plan, $payment, $actor);
        }

        $payment->update([
            'status' => PaymentStatus::Success,
            'paid_at' => now(),
            'tenant_subscription_id' => $subscription->id ?? $payment->tenant_subscription_id,
            'verified_by' => $actor?->id,
            'metadata' => array_merge($payment->metadata ?? [], [
                'channel' => $response->json('data.channel'),
                'paystack_id' => $response->json('data.id'),
            ]),
        ]);

        activity('payments')
            ->causedBy($actor)
            ->performedOn($payment)
            ->withProperties([
                'tenant_id' => $tenant->id,
                'reference' => $payment->reference,
                'amount_ngn' => (float) $payment->amount_ngn,
            ])
            ->log('Paystack payment verified and subscription activated');

        if ($subscription !== null) {
            app(NotificationService::class)->notifyPaymentSuccess($payment, $subscription);
        }

        return [
            'success' => true,
            'payment' => $payment->fresh(),
            'subscription' => $subscription,
            'message' => 'Payment verified and subscription activated.',
        ];
    }

    /**
     * Handles Paystack webhook with HMAC SHA-512 signature verification.
     */
    public function handlePaystackWebhook(string $rawPayload, string $signature): bool
    {
        $webhookSecret = (string) config('services.paystack.webhook_secret', config('services.paystack.secret_key', ''));
        if ($webhookSecret === '') {
            return false;
        }

        $computed = hash_hmac('sha512', $rawPayload, $webhookSecret);
        if (! hash_equals($computed, $signature)) {
            return false;
        }

        /** @var array<string, mixed>|null $payload */
        $payload = json_decode($rawPayload, true);
        if (! is_array($payload)) {
            return false;
        }

        if (($payload['event'] ?? '') === 'charge.success') {
            $reference = (string) ($payload['data']['reference'] ?? '');
            if ($reference !== '') {
                $this->verifyPaystack($reference);
            }
        }

        return true;
    }
}
