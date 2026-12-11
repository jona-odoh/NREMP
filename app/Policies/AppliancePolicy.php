<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Appliance;
use App\Models\User;

class AppliancePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function manage(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst);
    }

    public function update(User $user, Appliance $appliance): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $this->manage($user) && $user->tenant_id === $appliance->tenant_id;
    }
}
