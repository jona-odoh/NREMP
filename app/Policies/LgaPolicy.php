<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Lga;
use App\Models\User;

class LgaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Lga $lga): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $lga->tenant_id) {
            return false;
        }

        return $user->canAccessLga($lga->id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasRoleInTenant(UserRole::StateAdmin);
    }

    public function update(User $user, Lga $lga): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->tenant_id !== null
            && $user->tenant_id === $lga->tenant_id
            && $user->hasRoleInTenant(UserRole::StateAdmin);
    }

    public function verify(User $user, Lga $lga): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $lga->tenant_id) {
            return false;
        }

        if ($user->hasRoleInTenant(UserRole::StateAdmin)) {
            return true;
        }

        return $user->hasRoleInTenant(UserRole::LgaOfficer) && $user->canAccessLga($lga->id);
    }

    public function delete(User $user, Lga $lga): bool
    {
        return $user->isSuperAdmin();
    }
}
