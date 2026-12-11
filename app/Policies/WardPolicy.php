<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Ward;

class WardPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Ward $ward): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $ward->tenant_id) {
            return false;
        }

        return $user->canAccessWard($ward->id, $ward->lga_id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasRoleInTenant(UserRole::StateAdmin);
    }

    public function update(User $user, Ward $ward): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->tenant_id !== null
            && $user->tenant_id === $ward->tenant_id
            && $user->hasRoleInTenant(UserRole::StateAdmin);
    }

    public function delete(User $user, Ward $ward): bool
    {
        return $user->isSuperAdmin();
    }
}
