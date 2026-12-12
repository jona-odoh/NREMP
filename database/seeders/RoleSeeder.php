<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Services\PermissionCatalog;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Legacy Step 1 permissions preserved for backward compatibility.
     *
     * @var list<string>
     */
    public const array PERMISSIONS = [
        'tenants.view',
        'tenants.create',
        'tenants.update',
        'tenants.delete',
        'geography.view',
        'geography.manage',
        'communities.view',
        'communities.create',
        'communities.update',
        'communities.verify',
        'users.view',
        'users.invite',
        'users.manage',
        'planning.view',
        'planning.edit',
    ];

    /**
     * @return list<string>
     */
    public static function allPermissions(): array
    {
        return array_values(array_unique(array_merge(self::PERMISSIONS, PermissionCatalog::all())));
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::allPermissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        self::seedFederalRoles();

        Tenant::query()->pluck('id')->each(function (int $tenantId): void {
            self::seedRolesForTenant($tenantId);
        });
    }

    public static function seedFederalRoles(): void
    {
        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);

        foreach (self::allPermissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $catalogDefaults = PermissionCatalog::defaultRolePermissions();

        $superAdmin = Role::firstOrCreate([
            'tenant_id' => TenantContext::FEDERAL_TEAM_ID,
            'name' => UserRole::SuperAdmin->value,
            'guard_name' => 'web',
        ]);
        $superAdmin->syncPermissions(self::allPermissions());

        $federalAdmin = Role::firstOrCreate([
            'tenant_id' => TenantContext::FEDERAL_TEAM_ID,
            'name' => 'Federal Admin',
            'guard_name' => 'web',
        ]);
        $federalAdmin->syncPermissions(array_values(array_unique(array_merge(
            self::PERMISSIONS,
            $catalogDefaults['Federal Admin'] ?? [],
        ))));

        $energyAnalyst = Role::firstOrCreate([
            'tenant_id' => TenantContext::FEDERAL_TEAM_ID,
            'name' => UserRole::EnergyAnalyst->value,
            'guard_name' => 'web',
        ]);
        $energyAnalyst->syncPermissions(array_values(array_unique(array_merge(
            ['tenants.view', 'geography.view', 'communities.view', 'planning.view', 'planning.edit'],
            $catalogDefaults[UserRole::EnergyAnalyst->value] ?? [],
        ))));

        $stakeholder = Role::firstOrCreate([
            'tenant_id' => TenantContext::FEDERAL_TEAM_ID,
            'name' => UserRole::StakeholderViewer->value,
            'guard_name' => 'web',
        ]);
        $stakeholder->syncPermissions(array_values(array_unique(array_merge(
            ['tenants.view', 'geography.view', 'communities.view', 'planning.view'],
            $catalogDefaults[UserRole::StakeholderViewer->value] ?? [],
        ))));

        setPermissionsTeamId($previousTeamId);
    }

    public static function seedRolesForTenant(int $tenantId): void
    {
        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($tenantId);

        foreach (self::allPermissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $catalogDefaults = PermissionCatalog::defaultRolePermissions();

        $legacyMap = [
            UserRole::StateAdmin->value => [
                'geography.view', 'geography.manage',
                'communities.view', 'communities.create', 'communities.update', 'communities.verify',
                'users.view', 'users.invite', 'users.manage',
                'planning.view', 'planning.edit',
            ],
            UserRole::LgaOfficer->value => [
                'geography.view',
                'communities.view', 'communities.create', 'communities.update', 'communities.verify',
                'planning.view',
            ],
            UserRole::FieldCollector->value => [
                'geography.view',
                'communities.view', 'communities.create', 'communities.update',
            ],
            UserRole::EnergyAnalyst->value => [
                'geography.view',
                'communities.view',
                'planning.view', 'planning.edit',
            ],
            UserRole::StakeholderViewer->value => [
                'geography.view',
                'communities.view',
                'planning.view',
            ],
        ];

        foreach ($legacyMap as $roleName => $legacyPerms) {
            $role = Role::firstOrCreate([
                'tenant_id' => $tenantId,
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $merged = array_values(array_unique(array_merge($legacyPerms, $catalogDefaults[$roleName] ?? [])));
            $role->syncPermissions($merged);
        }

        setPermissionsTeamId($previousTeamId);
    }
}
