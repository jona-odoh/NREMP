<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public const int PAST_DUE_GRACE_DAYS = 7;

    /**
     * Seeds the 4 default SaaS plans idempotently.
     */
    public function seedDefaultPlans(): void
    {
        $plans = [
            [
                'slug' => 'free-trial',
                'name' => 'Free Trial',
                'price_ngn' => 0,
                'billing_cycle' => 'monthly',
                'trial_days' => 14,
                'max_users' => 5,
                'max_communities' => 100,
                'max_states' => 1,
                'features' => ['gis' => true, 'prioritisation' => true, 'reports' => true, 'comparison' => false, 'api' => false],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'state-basic',
                'name' => 'State Basic',
                'price_ngn' => 250000,
                'billing_cycle' => 'monthly',
                'trial_days' => 0,
                'max_users' => 20,
                'max_communities' => 5000,
                'max_states' => 1,
                'features' => ['gis' => true, 'prioritisation' => true, 'reports' => true, 'comparison' => false, 'api' => false],
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'state-pro',
                'name' => 'State Pro',
                'price_ngn' => 500000,
                'billing_cycle' => 'monthly',
                'trial_days' => 0,
                'max_users' => 50,
                'max_communities' => 0,
                'max_states' => 1,
                'features' => ['gis' => true, 'prioritisation' => true, 'reports' => true, 'comparison' => true, 'api' => true],
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'slug' => 'federal-enterprise',
                'name' => 'Federal Enterprise',
                'price_ngn' => 2500000,
                'billing_cycle' => 'monthly',
                'trial_days' => 0,
                'max_users' => 200,
                'max_communities' => 0,
                'max_states' => 37,
                'features' => ['gis' => true, 'prioritisation' => true, 'reports' => true, 'comparison' => true, 'api' => true],
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::query()->updateOrCreate(
                ['slug' => $plan['slug']],
                $plan,
            );
        }
    }

    public function createTrial(Tenant $tenant, ?SubscriptionPlan $plan = null, int $days = 14): TenantSubscription
    {
        if ($plan === null) {
            $plan = SubscriptionPlan::query()->where('slug', 'free-trial')->first();
            if ($plan === null) {
                $this->seedDefaultPlans();
                $plan = SubscriptionPlan::query()->where('slug', 'free-trial')->firstOrFail();
            }
        }

        $trialDays = $days > 0 ? $days : max(1, $plan->trial_days);
        $now = now();
        $trialEnds = (clone $now)->addDays($trialDays);

        /** @var TenantSubscription $sub */
        $sub = DB::transaction(function () use ($tenant, $plan, $now, $trialEnds): TenantSubscription {
            TenantSubscription::query()
                ->where('tenant_id', $tenant->id)
                ->whereIn('status', [SubscriptionStatus::Trial->value, SubscriptionStatus::Active->value])
                ->update(['status' => SubscriptionStatus::Expired->value]);

            $sub = TenantSubscription::query()->create([
                'tenant_id' => $tenant->id,
                'subscription_plan_id' => $plan->id,
                'status' => SubscriptionStatus::Trial,
                'starts_at' => $now,
                'ends_at' => $trialEnds,
                'trial_ends_at' => $trialEnds,
                'auto_renew' => false,
            ]);

            $tenant->update([
                'subscription_id' => $sub->id,
                'status' => TenantStatus::Trial,
                'trial_ends_at' => $trialEnds,
            ]);

            return $sub;
        });

        return $sub;
    }

    public function subscribe(Tenant $tenant, SubscriptionPlan $plan, ?Payment $payment = null, ?User $actor = null): TenantSubscription
    {
        $now = now();
        $endsAt = $this->calculateCycleEnd($now, $plan->billing_cycle);

        /** @var TenantSubscription $sub */
        $sub = DB::transaction(function () use ($tenant, $plan, $payment, $now, $endsAt): TenantSubscription {
            TenantSubscription::query()
                ->where('tenant_id', $tenant->id)
                ->whereIn('status', [SubscriptionStatus::Trial->value, SubscriptionStatus::Active->value, SubscriptionStatus::PastDue->value])
                ->update(['status' => SubscriptionStatus::Expired->value]);

            $sub = TenantSubscription::query()->create([
                'tenant_id' => $tenant->id,
                'subscription_plan_id' => $plan->id,
                'status' => SubscriptionStatus::Active,
                'starts_at' => $now,
                'ends_at' => $endsAt,
                'trial_ends_at' => null,
                'auto_renew' => true,
            ]);

            $tenant->update([
                'subscription_id' => $sub->id,
                'status' => TenantStatus::Active,
                'trial_ends_at' => null,
            ]);

            if ($payment !== null && $payment->tenant_subscription_id === null) {
                $payment->update(['tenant_subscription_id' => $sub->id]);
            }

            return $sub;
        });

        activity('subscriptions')
            ->causedBy($actor)
            ->performedOn($sub)
            ->withProperties([
                'tenant_id' => $tenant->id,
                'plan' => $plan->slug,
                'ends_at' => $endsAt->toIso8601String(),
            ])
            ->log("Tenant subscribed to {$plan->name}");

        return $sub;
    }

    public function renew(TenantSubscription $subscription): TenantSubscription
    {
        $plan = $subscription->plan;
        $base = $subscription->ends_at !== null && $subscription->ends_at->isFuture()
            ? $subscription->ends_at
            : now();

        $newEnds = $this->calculateCycleEnd($base, $plan->billing_cycle);

        $subscription->update([
            'status' => SubscriptionStatus::Active,
            'ends_at' => $newEnds,
        ]);

        $subscription->tenant->update(['status' => TenantStatus::Active]);

        return $subscription->fresh() ?? $subscription;
    }

    public function cancel(TenantSubscription $subscription, string $reason, ?User $actor = null): TenantSubscription
    {
        $subscription->update([
            'status' => SubscriptionStatus::Cancelled,
            'auto_renew' => false,
            'cancelled_at' => now(),
            'cancelled_reason' => trim($reason),
        ]);

        activity('subscriptions')
            ->causedBy($actor)
            ->performedOn($subscription)
            ->withProperties([
                'tenant_id' => $subscription->tenant_id,
                'reason' => trim($reason),
            ])
            ->log('Subscription cancelled');

        return $subscription->fresh() ?? $subscription;
    }

    /**
     * Checks whether a tenant has active subscription or valid trial/grace-period access.
     */
    public function checkAccess(Tenant $tenant): bool
    {
        if ($tenant->isPlatform()) {
            return true;
        }

        if ($tenant->isSuspended()) {
            return false;
        }

        $sub = $tenant->activeSubscription()->first();
        if ($sub === null) {
            return false;
        }

        if ($sub->status === SubscriptionStatus::Trial) {
            $trialEnd = $sub->trial_ends_at ?? $sub->ends_at;

            return $trialEnd !== null && $trialEnd->isFuture();
        }

        if ($sub->status === SubscriptionStatus::Active) {
            return $sub->ends_at === null || $sub->ends_at->isFuture();
        }

        if ($sub->status === SubscriptionStatus::PastDue) {
            return $sub->ends_at !== null
                && $sub->ends_at->copy()->addDays(self::PAST_DUE_GRACE_DAYS)->isFuture();
        }

        return false;
    }

    private function calculateCycleEnd(Carbon $start, string $billingCycle): Carbon
    {
        return match ($billingCycle) {
            'yearly' => (clone $start)->addYear(),
            'termly' => (clone $start)->addMonths(4),
            default => (clone $start)->addMonth(),
        };
    }
}
