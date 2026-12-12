<?php

namespace App\Policies;

use App\Enums\PrioritisationScope;
use App\Enums\PrioritisationStatus;
use App\Enums\UserRole;
use App\Models\PrioritisationRun;
use App\Models\User;

class PrioritisationRunPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, PrioritisationRun $run): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        // National runs are visible ONLY to Federal Super Admin
        if ($run->scope === PrioritisationScope::National || $run->tenant_id === null) {
            return false;
        }

        if ($user->tenant_id !== $run->tenant_id) {
            return false;
        }

        // Stakeholder Viewer can view PUBLISHED runs only
        if ($user->hasRoleInTenant(UserRole::StakeholderViewer)) {
            return $run->status === PrioritisationStatus::Published;
        }

        return true;
    }

    public function create(User $user, string $scope = 'state', ?int $stateId = null): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($scope === PrioritisationScope::National->value) {
            return false;
        }

        if ($user->hasRoleInTenant(UserRole::StakeholderViewer) || $user->hasRoleInTenant(UserRole::FieldCollector)) {
            return false;
        }

        if ($scope === PrioritisationScope::State->value) {
            if (! $user->hasRoleInTenant(UserRole::StateAdmin) && ! $user->hasRoleInTenant(UserRole::EnergyAnalyst)) {
                return false;
            }

            if ($stateId !== null && $user->state_id !== null && $user->state_id !== $stateId) {
                return false;
            }

            return true;
        }

        return $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst)
            || $user->hasRoleInTenant(UserRole::LgaOfficer);
    }

    public function publish(User $user, PrioritisationRun $run): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $run->tenant_id !== null
            && $user->tenant_id === $run->tenant_id
            && $user->hasRoleInTenant(UserRole::StateAdmin);
    }
}
