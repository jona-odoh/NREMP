<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasRoleInTenant(UserRole::StateAdmin);
    }

    public function view(User $user, User $model): bool
    {
        if ($user->isSuperAdmin() || $user->id === $model->id) {
            return true;
        }

        return $user->tenant_id !== null
            && $user->tenant_id === $model->tenant_id
            && $user->hasRoleInTenant(UserRole::StateAdmin);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasRoleInTenant(UserRole::StateAdmin);
    }

    public function update(User $user, User $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->tenant_id !== null
            && $user->tenant_id === $model->tenant_id
            && $user->hasRoleInTenant(UserRole::StateAdmin);
    }

    public function delete(User $user, User $model): bool
    {
        if ($user->id === $model->id) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->tenant_id !== null
            && $user->tenant_id === $model->tenant_id
            && $user->hasRoleInTenant(UserRole::StateAdmin);
    }
}
