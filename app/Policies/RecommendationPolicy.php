<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Recommendation;
use App\Models\User;

class RecommendationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst)
            || $user->hasRoleInTenant(UserRole::LgaOfficer)
            || $user->hasRoleInTenant(UserRole::StakeholderViewer);
    }

    public function view(User $user, Recommendation $recommendation): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $recommendation->tenant_id) {
            return false;
        }

        if (
            $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst)
            || $user->hasRoleInTenant(UserRole::StakeholderViewer)
        ) {
            return true;
        }

        return $user->hasRoleInTenant(UserRole::LgaOfficer) && $user->canAccessLga($recommendation->lga_id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst);
    }

    public function approve(User $user, Recommendation $recommendation): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $recommendation->tenant_id) {
            return false;
        }

        if ($user->state_id !== null && $user->state_id !== $recommendation->state_id) {
            return false;
        }

        return $user->hasRoleInTenant(UserRole::StateAdmin);
    }
}
