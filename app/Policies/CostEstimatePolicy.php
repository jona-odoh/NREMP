<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\CostEstimate;
use App\Models\User;

class CostEstimatePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, CostEstimate $estimate): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->tenant_id !== null && $user->tenant_id === $estimate->tenant_id;
    }

    public function approve(User $user, CostEstimate $estimate): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->tenant_id === null || $user->tenant_id !== $estimate->tenant_id) {
            return false;
        }

        $rec = $estimate->recommendation;
        if ($user->state_id !== null && $rec->state_id !== $user->state_id) {
            return false;
        }

        return $user->hasRoleInTenant(UserRole::StateAdmin);
    }
}
