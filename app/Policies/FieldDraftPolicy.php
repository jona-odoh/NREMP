<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\FieldDraft;
use App\Models\User;

class FieldDraftPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::LgaOfficer)
            || $user->hasRoleInTenant(UserRole::FieldCollector);
    }

    public function view(User $user, FieldDraft $draft): bool
    {
        return $user->isSuperAdmin() || $draft->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, FieldDraft $draft): bool
    {
        return $user->isSuperAdmin() || $draft->user_id === $user->id;
    }

    public function delete(User $user, FieldDraft $draft): bool
    {
        return $user->isSuperAdmin() || $draft->user_id === $user->id;
    }
}
