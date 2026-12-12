<?php

namespace App\Services;

use App\Enums\UserRole;

class PermissionCatalog
{
    /**
     * Canonical module-grouped permissions (~75 permissions across 19 modules).
     *
     * @return array<string, list<string>>
     */
    public static function modules(): array
    {
        return [
            'Dashboard' => ['dashboard.view'],
            'Public Reports' => ['reports.view', 'reports.add', 'reports.edit', 'reports.delete', 'reports.verify', 'reports.export'],
            'Field Visits' => ['field_visits.view', 'field_visits.add', 'field_visits.edit', 'field_visits.delete', 'field_visits.verify'],
            'Verification' => ['verification.view', 'verification.verify', 'verification.approve'],
            'GIS Map' => ['gis.view', 'gis.export'],
            'Assessments' => ['assessments.view', 'assessments.add', 'assessments.edit', 'assessments.delete', 'assessments.approve'],
            'Appliances' => ['appliances.view', 'appliances.add', 'appliances.edit', 'appliances.delete'],
            'Solar Profiles' => ['solar_profiles.view', 'solar_profiles.add', 'solar_profiles.edit', 'solar_profiles.delete'],
            'Assessment Parameters' => ['parameters.view', 'parameters.edit'],
            'Recommendations' => ['recommendations.view', 'recommendations.add', 'recommendations.edit', 'recommendations.delete', 'recommendations.approve'],
            'Cost Templates' => ['cost_templates.view', 'cost_templates.add', 'cost_templates.edit', 'cost_templates.delete'],
            'Prioritisation' => ['prioritisation.view', 'prioritisation.add', 'prioritisation.edit', 'prioritisation.delete', 'prioritisation.publish', 'prioritisation.export'],
            'Investment Plans' => ['plans.view', 'plans.add', 'plans.edit', 'plans.delete', 'plans.approve', 'plans.publish', 'plans.export'],
            'Reports' => ['report_exports.view', 'report_exports.add', 'report_exports.export'],
            'Users' => ['users.view', 'users.add', 'users.edit', 'users.delete'],
            'Tenants' => ['tenants.view', 'tenants.add', 'tenants.edit', 'tenants.delete'],
            'Subscriptions' => ['subscriptions.view', 'subscriptions.add', 'subscriptions.edit', 'subscriptions.delete'],
            'Payments' => ['payments.view', 'payments.add', 'payments.edit', 'payments.export'],
            'Settings' => ['settings.view', 'settings.edit'],
        ];
    }

    /**
     * Flat list of all permission names.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        $list = [];
        foreach (self::modules() as $perms) {
            foreach ($perms as $p) {
                $list[] = $p;
            }
        }

        return array_values(array_unique($list));
    }

    /**
     * Default permissions for each built-in role.
     *
     * @return array<string, list<string>>
     */
    public static function defaultRolePermissions(): array
    {
        $all = self::all();

        $stateAdmin = array_values(array_filter(
            $all,
            static fn (string $p): bool => ! str_starts_with($p, 'tenants.') && ! str_starts_with($p, 'subscriptions.delete'),
        ));

        return [
            UserRole::SuperAdmin->value => $all,
            'Federal Admin' => array_values(array_filter(
                $all,
                static fn (string $p): bool => ! str_starts_with($p, 'subscriptions.delete'),
            )),
            UserRole::StateAdmin->value => $stateAdmin,
            UserRole::EnergyAnalyst->value => [
                'dashboard.view',
                'reports.view',
                'field_visits.view',
                'gis.view',
                'assessments.view', 'assessments.add', 'assessments.edit',
                'appliances.view', 'appliances.add', 'appliances.edit',
                'solar_profiles.view', 'solar_profiles.add', 'solar_profiles.edit',
                'parameters.view', 'parameters.edit',
                'recommendations.view', 'recommendations.add', 'recommendations.edit',
                'cost_templates.view', 'cost_templates.add', 'cost_templates.edit',
                'prioritisation.view', 'prioritisation.add', 'prioritisation.edit',
                'plans.view', 'plans.add', 'plans.edit',
                'report_exports.view', 'report_exports.add', 'report_exports.export',
            ],
            UserRole::LgaOfficer->value => [
                'dashboard.view',
                'reports.view', 'reports.edit', 'reports.verify',
                'field_visits.view', 'field_visits.add', 'field_visits.edit', 'field_visits.verify',
                'verification.view', 'verification.verify',
                'gis.view',
                'assessments.view',
                'recommendations.view',
                'prioritisation.view',
                'report_exports.view', 'report_exports.add',
            ],
            UserRole::FieldCollector->value => [
                'dashboard.view',
                'reports.view',
                'field_visits.view', 'field_visits.add',
                'gis.view',
            ],
            UserRole::StakeholderViewer->value => [
                'dashboard.view',
                'reports.view',
                'gis.view',
                'assessments.view',
                'recommendations.view',
                'prioritisation.view',
                'plans.view',
                'report_exports.view',
            ],
        ];
    }
}
