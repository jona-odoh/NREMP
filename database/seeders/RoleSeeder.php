<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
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

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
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

        $superAdmin = Role::firstOrCreate([
            'tenant_id' => TenantContext::FEDERAL_TEAM_ID,
            'name' => UserRole::SuperAdmin->value,
            'guard_name' => 'web',
        ]);
        $superAdmin->syncPermissions(self::PERMISSIONS);

        $energyAnalyst = Role::firstOrCreate([
            'tenant_id' => TenantContext::FEDERAL_TEAM_ID,
            'name' => UserRole::EnergyAnalyst->value,
            'guard_name' => 'web',
        ]);
        $energyAnalyst->syncPermissions(['tenants.view', 'geography.view', 'communities.view', 'planning.view', 'planning.edit']);

        $stakeholder = Role::firstOrCreate([
            'tenant_id' => TenantContext::FEDERAL_TEAM_ID,
            'name' => UserRole::StakeholderViewer->value,
            'guard_name' => 'web',
        ]);
        $stakeholder->syncPermissions(['tenants.view', 'geography.view', 'communities.view', 'planning.view']);

        setPermissionsTeamId($previousTeamId);
    }

    public static function seedRolesForTenant(int $tenantId): void
    {
        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($tenantId);

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $rolePermissions = [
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

        foreach ($rolePermissions as $roleName => $permissions) {
            $role = Role::firstOrCreate([
                'tenant_id' => $tenantId,
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $role->syncPermissions($permissions);
        }

        setPermissionsTeamId($previousTeamId);
    }
}
