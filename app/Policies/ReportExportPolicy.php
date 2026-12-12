<?php

namespace App\Policies;

use App\Enums\ReportExportType;
use App\Enums\UserRole;
use App\Models\ReportExport;
use App\Models\User;

class ReportExportPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ReportExport $export): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $export->tenant_id !== null && $user->tenant_id === $export->tenant_id;
    }

    public function generate(User $user, ReportExportType $type): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($type === ReportExportType::NationalPriorityReport) {
            return false;
        }

        if ($type === ReportExportType::PartnerPipeline) {
            return $user->hasRoleInTenant(UserRole::StateAdmin);
        }

        return $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst)
            || $user->hasRoleInTenant(UserRole::LgaOfficer);
    }
}
