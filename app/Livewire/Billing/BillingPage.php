<?php

namespace App\Livewire\Billing;

use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\DeletionService;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app')]
class BillingPage extends Component
{
    public string $cancelReason = '';

    public bool $acceptTerms = false;

    public string $refundReason = '';

    public string $deletionReason = '';

    public function subscribeToPlan(int $planId, PaymentService $paymentService, TenantContext $tenantContext): mixed
    {
        $this->validate([
            'acceptTerms' => ['accepted'],
        ], [
            'acceptTerms.accepted' => 'You must agree to the Terms and Privacy Policy before proceeding.',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get() ?? $user->tenant;
        abort_if($tenant === null, 404);

        $plan = SubscriptionPlan::query()->where('is_active', true)->findOrFail($planId);

        if ((float) $plan->price_ngn <= 0.0) {
            app(SubscriptionService::class)->createTrial($tenant, $plan);
            session()->flash('status', "Trial plan \"{$plan->name}\" activated.");

            return null;
        }

        try {
            $init = $paymentService->initiatePaystack(
                $tenant,
                $plan,
                route('billing.callback'),
                $user->email,
            );

            return redirect()->away($init['authorization_url']);
        } catch (Throwable $e) {
            session()->flash('error', 'Paystack checkout error: '.$e->getMessage());

            return null;
        }
    }

    public function requestRefund(TenantContext $tenantContext): void
    {
        $this->validate([
            'refundReason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get() ?? $user->tenant;
        abort_if($tenant === null, 404);

        activity('billing')
            ->causedBy($user)
            ->performedOn($tenant)
            ->withProperties([
                'tenant_id' => $tenant->id,
                'reason' => trim($this->refundReason),
                'requested_by_email' => $user->email,
            ])
            ->log('Tenant submitted refund request for Super Admin review');

        $this->refundReason = '';
        session()->flash('status', 'Refund request submitted. Super Admin will review eligibility under our 7-day Refund Policy and process via Paystack within 7-14 business days.');
    }

    public function requestDataDeletion(DeletionService $deletionService): void
    {
        $this->validate([
            'deletionReason' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $deletionService->requestDeletion($user, $this->deletionReason);
        $this->deletionReason = '';

        session()->flash('status', 'Data deletion request submitted. Super Admin will review and anonymise your personal data.');
    }

    public function cancelSubscription(SubscriptionService $subscriptionService, TenantContext $tenantContext): void
    {
        $this->validate(['cancelReason' => ['required', 'string', 'min:5', 'max:500']]);

        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get() ?? $user->tenant;
        abort_if($tenant === null, 404);

        $sub = $tenant->activeSubscription()->first();
        if ($sub !== null) {
            $subscriptionService->cancel($sub, $this->cancelReason, $user);
            $this->cancelReason = '';
            session()->flash('status', 'Subscription cancelled.');
        }
    }

    public function render(TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get() ?? $user->tenant;
        abort_if($tenant === null, 404);

        $subscription = $tenant->activeSubscription()->with('plan')->first();
        $plans = SubscriptionPlan::query()->where('is_active', true)->orderBy('sort_order')->get();
        $payments = Payment::query()
            ->where('tenant_id', $tenant->id)
            ->latest('id')
            ->limit(25)
            ->get();

        return view('livewire.billing.billing-page', [
            'tenant' => $tenant,
            'subscription' => $subscription,
            'plans' => $plans,
            'payments' => $payments,
        ]);
    }
}
