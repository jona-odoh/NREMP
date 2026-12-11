<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\AssessmentParameter;
use App\Models\User;

class AssessmentParameterPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function manage(User $user, ?int $targetTenantId = null, ?int $targetStateId = null): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! $user->hasRoleInTenant(UserRole::StateAdmin) && ! $user->hasRoleInTenant(UserRole::EnergyAnalyst)) {
            return false;
        }

        if ($targetTenantId !== null && $user->tenant_id !== $targetTenantId) {
            return false;
        }

        if ($targetStateId !== null && $user->state_id !== null && $user->state_id !== $targetStateId) {
            return false;
        }

        return true;
    }

    public function update(User $user, AssessmentParameter $parameter): bool
    {
        return $this->manage($user, $parameter->tenant_id, $parameter->state_id);
    }
}
