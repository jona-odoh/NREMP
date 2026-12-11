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
            && $user->effectiveLgaIds() !== []
            && in_array($publicReport->lga_id, $user->effectiveLgaIds(), true);
    }

    public function create(?User $user = null): bool
    {
        return true;
    }

    public function update(User $user, PublicReport $publicReport): bool
    {
        return $this->verify($user, $publicReport);
    }

    public function verify(User $user, PublicReport $publicReport): bool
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
            && $user->effectiveLgaIds() !== []
            && in_array($publicReport->lga_id, $user->effectiveLgaIds(), true);
    }

    public function reject(User $user, PublicReport $publicReport): bool
    {
        return $this->verify($user, $publicReport);
    }

    public function requestChanges(User $user, PublicReport $publicReport): bool
    {
        return $this->verify($user, $publicReport);
    }

    public function assign(User $user, PublicReport $publicReport): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->tenant_id !== null
            && $user->tenant_id === $publicReport->tenant_id
            && $user->hasRoleInTenant(UserRole::StateAdmin);
    }

    public function reopen(User $user, PublicReport $publicReport): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->tenant_id !== null
            && $user->tenant_id === $publicReport->tenant_id
            && $user->hasRoleInTenant(UserRole::StateAdmin);
    }

    public function delete(User $user, PublicReport $publicReport): bool
    {
        return $user->isSuperAdmin();
    }
}
