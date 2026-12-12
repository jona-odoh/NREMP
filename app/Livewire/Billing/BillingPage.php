<?php

namespace App\Livewire\Billing;

use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\User;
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

    public function subscribeToPlan(int $planId, PaymentService $paymentService, TenantContext $tenantContext): mixed
    {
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
