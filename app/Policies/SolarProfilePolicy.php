<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SolarProfile;
use App\Models\User;

class SolarProfilePolicy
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

    public function update(User $user, SolarProfile $profile): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $this->manage($user) && $user->tenant_id === $profile->tenant_id;
    }
}
