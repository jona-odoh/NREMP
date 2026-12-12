<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Models\Community;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Scopes\TenantScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SuperAdminService
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
    ) {}

    /**
     * Platform-level SaaS KPIs across all tenants (bypasses TenantScope explicitly).
     *
     * @return array<string, mixed>
     */
    public function getDashboardStats(): array
    {
        $totalTenants = Tenant::query()->where('tenant_type', '!=', TenantType::Platform->value)->count();
        $activeSubs = TenantSubscription::query()->where('status', SubscriptionStatus::Active->value)->count();
        $trialSubs = TenantSubscription::query()->where('status', SubscriptionStatus::Trial->value)->count();
        $suspendedTenants = Tenant::query()->where('status', TenantStatus::Suspended->value)->count();

        $mrr = (float) DB::table('tenant_subscriptions as ts')
            ->join('subscription_plans as sp', 'sp.id', '=', 'ts.subscription_plan_id')
            ->where('ts.status', SubscriptionStatus::Active->value)
            ->sum('sp.price_ngn');

        $totalRevenue = (float) Payment::withoutGlobalScope(TenantScope::class)
            ->where('status', PaymentStatus::Success->value)
            ->sum('amount_ngn');

        $totalUsers = User::withoutGlobalScope(TenantScope::class)->count();
        $totalCommunities = Community::withoutGlobalScope(TenantScope::class)->count();

        $recentTenants = Tenant::query()
            ->with(['state:id,name', 'activeSubscription.plan'])
            ->where('tenant_type', '!=', TenantType::Platform->value)
            ->latest('id')
            ->limit(8)
            ->get();

        $recentPayments = Payment::withoutGlobalScope(TenantScope::class)
            ->with('tenant:id,name,slug')
            ->latest('id')
            ->limit(8)
            ->get();

        return [
            'kpis' => [
                'total_tenants' => $totalTenants,
                'active_subscriptions' => $activeSubs,
                'trial_subscriptions' => $trialSubs,
                'suspended_tenants' => $suspendedTenants,
                'mrr_ngn' => round($mrr, 2),
                'total_revenue_ngn' => round($totalRevenue, 2),
                'total_users' => $totalUsers,
                'total_communities' => $totalCommunities,
            ],
            'recent_tenants' => $recentTenants,
            'recent_payments' => $recentPayments,
        ];
    }

    public function suspendTenant(User $actor, Tenant $tenant, string $reason = ''): Tenant
    {
        $tenant->update(['status' => TenantStatus::Suspended]);

        activity('super_admin')
            ->causedBy($actor)
            ->performedOn($tenant)
            ->withProperties(['tenant_id' => $tenant->id, 'reason' => $reason])
            ->log("Tenant {$tenant->name} suspended");

        return $tenant->fresh() ?? $tenant;
    }

    public function activateTenant(User $actor, Tenant $tenant): Tenant
    {
        $tenant->update(['status' => TenantStatus::Active]);

        activity('super_admin')
            ->causedBy($actor)
            ->performedOn($tenant)
            ->withProperties(['tenant_id' => $tenant->id])
            ->log("Tenant {$tenant->name} activated");

        return $tenant->fresh() ?? $tenant;
    }

    public function cancelTenant(User $actor, Tenant $tenant, string $reason = ''): Tenant
    {
        $tenant->update(['status' => TenantStatus::Cancelled]);

        $sub = $tenant->activeSubscription()->first();
        if ($sub !== null) {
            $this->subscriptionService->cancel($sub, $reason !== '' ? $reason : 'Tenant cancelled by Super Admin', $actor);
        }

        activity('super_admin')
            ->causedBy($actor)
            ->performedOn($tenant)
            ->withProperties(['tenant_id' => $tenant->id, 'reason' => $reason])
            ->log("Tenant {$tenant->name} cancelled");

        return $tenant->fresh() ?? $tenant;
    }

    /**
     * Logs Super Admin tenant switch / impersonation event.
     */
    public function logTenantSwitch(User $superAdmin, Tenant $tenant): void
    {
        activity('super_admin')
            ->causedBy($superAdmin)
            ->performedOn($tenant)
            ->withProperties(['tenant_id' => $tenant->id, 'slug' => $tenant->slug])
            ->log("Super Admin switched to tenant {$tenant->name}");
    }

    /**
     * Creates or updates a Tenant from Super Admin portal and optionally starts a trial or plan.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveTenant(User $actor, array $data, ?Tenant $existing = null): Tenant
    {
        $slug = Str::slug((string) ($data['slug'] ?? $data['name']));
        $payload = [
            'name' => trim((string) $data['name']),
            'slug' => $slug,
            'tenant_type' => TenantType::from((string) ($data['tenant_type'] ?? 'state')),
            'parent_tenant_id' => ! empty($data['parent_tenant_id']) ? (int) $data['parent_tenant_id'] : null,
            'state_id' => ! empty($data['state_id']) ? (int) $data['state_id'] : null,
            'status' => TenantStatus::from((string) ($data['status'] ?? 'trial')),
            'plan' => (string) ($data['plan'] ?? 'state'),
            'contact_email' => trim((string) $data['contact_email']),
            'contact_phone' => isset($data['contact_phone']) ? trim((string) $data['contact_phone']) : null,
            'created_by' => $existing->created_by ?? $actor->id,
        ];

        if ($existing !== null) {
            $existing->update($payload);
            $tenant = $existing->fresh() ?? $existing;
        } else {
            $tenant = Tenant::query()->create($payload);
        }

        if (! empty($data['subscription_plan_id'])) {
            $plan = SubscriptionPlan::query()->find((int) $data['subscription_plan_id']);
            if ($plan !== null) {
                if ($plan->slug === 'free-trial' || ! empty($data['trial_days'])) {
                    $this->subscriptionService->createTrial($tenant, $plan, (int) ($data['trial_days'] ?? 14));
                } else {
                    $this->subscriptionService->subscribe($tenant, $plan, null, $actor);
                }
            }
        }

        return $tenant;
    }
}
