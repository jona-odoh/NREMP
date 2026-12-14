<?php

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('Super Admin gets 200 on /super-admin/error-logs, Federal Admin gets 403, and Guest redirects to login', function () {
    // Guest redirects to login
    $this->get('/super-admin/error-logs')->assertRedirect('/login');

    // Super Admin gets 200
    $superAdmin = User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => null,
        'name' => 'Super Admin',
        'email' => 'super@remp.com.ng',
        'password' => bcrypt('password'),
        'status' => UserStatus::Active,
    ]);
    setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);
    Role::query()->firstOrCreate([
        'name' => UserRole::SuperAdmin->value,
        'guard_name' => 'web',
        'tenant_id' => TenantContext::FEDERAL_TEAM_ID,
    ]);
    $superAdmin->assignRole(UserRole::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->get('/super-admin/error-logs')
        ->assertOk()
        ->assertSee('Error Logs & Discord Monitor')
        ->assertSee('No errors — your app is healthy.');

    // Federal tenant user gets 403
    $federalTenant = Tenant::query()->create([
        'name' => 'Federal Ministry of Power',
        'slug' => 'federal',
        'tenant_type' => TenantType::Federal,
        'status' => TenantStatus::Active,
        'plan' => 'federal',
        'contact_email' => 'federal@remp.com.ng',
    ]);
    RoleSeeder::seedRolesForTenant($federalTenant->id);

    $federalAdmin = User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $federalTenant->id,
        'name' => 'Federal Admin',
        'email' => 'fedadmin@remp.com.ng',
        'password' => bcrypt('password'),
        'status' => UserStatus::Active,
    ]);
    setPermissionsTeamId($federalTenant->id);
    $federalAdmin->assignRole(UserRole::StateAdmin->value);

    $this->actingAs($federalAdmin)
        ->get('/super-admin/error-logs')
        ->assertForbidden();
});
