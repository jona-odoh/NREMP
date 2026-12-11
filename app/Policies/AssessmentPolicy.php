<?php

namespace App\Policies;

use App\Enums\AssessmentStatus;
use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\User;

class AssessmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst)
            || $user->hasRoleInTenant(UserRole::LgaOfficer)
            || $user->hasRoleInTenant(UserRole::StakeholderViewer);
    }

    public function view(User $user, Assessment $assessment): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $assessment->tenant_id) {
            return false;
        }

        if (
            $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst)
            || $user->hasRoleInTenant(UserRole::StakeholderViewer)
        ) {
            return true;
        }

        return $user->hasRoleInTenant(UserRole::LgaOfficer) && $user->canAccessLga($assessment->lga_id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst);
    }

    public function update(User $user, Assessment $assessment): bool
    {
        if ($assessment->status !== AssessmentStatus::Draft) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->tenant_id !== null
            && $user->tenant_id === $assessment->tenant_id
            && ($user->hasRoleInTenant(UserRole::StateAdmin) || $user->hasRoleInTenant(UserRole::EnergyAnalyst));
    }

    public function recalculate(User $user, Assessment $assessment): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->tenant_id !== null
            && $user->tenant_id === $assessment->tenant_id
            && ($user->hasRoleInTenant(UserRole::StateAdmin) || $user->hasRoleInTenant(UserRole::EnergyAnalyst));
    }
}
