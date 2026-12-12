<?php

namespace App\Policies;

use App\Enums\PlanStatus;
use App\Enums\UserRole;
use App\Models\InvestmentPlan;
use App\Models\User;

class InvestmentPlanPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, InvestmentPlan $plan): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($plan->tenant_id === null || $user->tenant_id !== $plan->tenant_id) {
            return false;
        }

        if ($user->hasRoleInTenant(UserRole::StakeholderViewer)) {
            return $plan->status === PlanStatus::Published;
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst);
    }

    public function approve(User $user, InvestmentPlan $plan): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $plan->tenant_id !== null
            && $user->tenant_id === $plan->tenant_id
            && $user->hasRoleInTenant(UserRole::StateAdmin);
    }
}
