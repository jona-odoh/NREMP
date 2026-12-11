<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Community;
use App\Models\User;

class CommunityPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Community $community): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $community->tenant_id) {
            return false;
        }

        return $user->canAccessWard($community->ward_id, $community->lga_id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::LgaOfficer)
            || $user->hasRoleInTenant(UserRole::FieldCollector);
    }

    public function update(User $user, Community $community): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $community->tenant_id) {
            return false;
        }

        if ($user->hasRoleInTenant(UserRole::StateAdmin)) {
            return true;
        }

        return ($user->hasRoleInTenant(UserRole::LgaOfficer) || $user->hasRoleInTenant(UserRole::FieldCollector))
            && $user->canAccessWard($community->ward_id, $community->lga_id);
    }

    public function verify(User $user, Community $community): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $community->tenant_id) {
            return false;
        }

        if ($user->hasRoleInTenant(UserRole::StateAdmin)) {
            return true;
        }

        return $user->hasRoleInTenant(UserRole::LgaOfficer) && $user->canAccessLga($community->lga_id);
    }

    public function delete(User $user, Community $community): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->tenant_id !== null
            && $user->tenant_id === $community->tenant_id
            && $user->hasRoleInTenant(UserRole::StateAdmin);
    }
}
