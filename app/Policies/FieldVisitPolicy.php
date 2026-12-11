<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\FieldVisit;
use App\Models\User;

class FieldVisitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::LgaOfficer)
            || $user->hasRoleInTenant(UserRole::FieldCollector)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst)
            || $user->hasRoleInTenant(UserRole::StakeholderViewer);
    }

    public function view(User $user, FieldVisit $visit): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $visit->tenant_id) {
            return false;
        }

        if (
            $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst)
            || $user->hasRoleInTenant(UserRole::StakeholderViewer)
        ) {
            return true;
        }

        if ($user->hasRoleInTenant(UserRole::FieldCollector)) {
            return $visit->collector_id === $user->id || $user->canAccessLga($visit->lga_id);
        }

        if ($user->hasRoleInTenant(UserRole::LgaOfficer)) {
            return $user->effectiveLgaIds() !== [] && in_array($visit->lga_id, $user->effectiveLgaIds(), true);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::LgaOfficer)
            || $user->hasRoleInTenant(UserRole::FieldCollector);
    }

    public function createInGeography(User $user, int $lgaId, ?int $wardId = null): bool
    {
        if ($user->isSuperAdmin() || $user->hasRoleInTenant(UserRole::StateAdmin)) {
            return true;
        }

        if (! $user->hasRoleInTenant(UserRole::FieldCollector) && ! $user->hasRoleInTenant(UserRole::LgaOfficer)) {
            return false;
        }

        if ($user->effectiveLgaIds() === [] || ! in_array($lgaId, $user->effectiveLgaIds(), true)) {
            return false;
        }

        if ($wardId !== null && is_array($user->assigned_ward_ids) && $user->assigned_ward_ids !== []) {
            $wardIds = array_map(static fn (mixed $id): int => (int) $id, $user->assigned_ward_ids);

            return in_array($wardId, $wardIds, true);
        }

        return true;
    }

    public function update(User $user, FieldVisit $visit): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $visit->tenant_id) {
            return false;
        }

        if ($user->hasRoleInTenant(UserRole::StateAdmin)) {
            return true;
        }

        // Verified visits cannot be edited by non-State Admins
        if ($visit->visit_status === VisitStatus::Verified) {
            return false;
        }

        return $visit->collector_id === $user->id
            && in_array($visit->visit_status, [VisitStatus::Draft, VisitStatus::Rejected], true);
    }

    public function verify(User $user, FieldVisit $visit): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $visit->tenant_id) {
            return false;
        }

        if ($user->hasRoleInTenant(UserRole::StateAdmin)) {
            return true;
        }

        return $user->hasRoleInTenant(UserRole::LgaOfficer)
            && $user->effectiveLgaIds() !== []
            && in_array($visit->lga_id, $user->effectiveLgaIds(), true);
    }

    public function reject(User $user, FieldVisit $visit): bool
    {
        return $this->verify($user, $visit);
    }

    public function delete(User $user, FieldVisit $visit): bool
    {
        return $user->isSuperAdmin()
            || ($user->tenant_id === $visit->tenant_id && $user->hasRoleInTenant(UserRole::StateAdmin));
    }
}
