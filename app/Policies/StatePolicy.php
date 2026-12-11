<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\State;
use App\Models\User;

class StatePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, State $state): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->state_id === $state->id || ($user->tenant_id !== null && $user->tenant_id === $state->tenant_id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, State $state): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $state->tenant_id) {
            return false;
        }

        return $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst);
    }

    public function delete(User $user, State $state): bool
    {
        return $user->isSuperAdmin();
    }
}
