<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\PublicReport;
use App\Models\User;

class PublicReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::LgaOfficer)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst)
            || $user->hasRoleInTenant(UserRole::StakeholderViewer);
    }

    public function view(User $user, PublicReport $publicReport): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $publicReport->tenant_id) {
            return false;
        }

        if (
            $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst)
            || $user->hasRoleInTenant(UserRole::StakeholderViewer)
        ) {
            return true;
        }

        return $user->hasRoleInTenant(UserRole::LgaOfficer)
            && $user->canAccessLga($publicReport->lga_id);
    }

    public function create(?User $user = null): bool
    {
        return true;
    }

    public function update(User $user, PublicReport $publicReport): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $publicReport->tenant_id) {
            return false;
        }

        if ($user->hasRoleInTenant(UserRole::StateAdmin)) {
            return true;
        }

        return $user->hasRoleInTenant(UserRole::LgaOfficer)
            && $user->canAccessLga($publicReport->lga_id);
    }

    public function delete(User $user, PublicReport $publicReport): bool
    {
        return $user->isSuperAdmin();
    }
}
