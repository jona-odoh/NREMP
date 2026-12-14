<?php

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('GET /map renders 200 for Super Admin and State Admin without array-property error and redirects guests', function () {
    $this->get('/map')->assertRedirect('/login');

    $state = State::factory()->create(['name' => 'Kogi', 'slug' => 'kogi', 'code' => 'KG']);
    $lga = Lga::factory()->create(['state_id' => $state->id, 'name' => 'Okene', 'slug' => 'okene']);
    Ward::factory()->create(['lga_id' => $lga->id, 'name' => 'Bariki', 'slug' => 'bariki']);

    $superAdmin = User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => null,
        'name' => 'Super Admin',
        'email' => 'admin@remp.com.ng',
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
        ->get('/map')
        ->assertOk()
        ->assertSee('National GIS Electrification Map')
        ->assertSee('Kogi (KG)');

    $kogiTenant = Tenant::query()->create([
        'name' => 'Kogi State REA',
        'slug' => 'kogi',
        'state_id' => $state->id,
        'tenant_type' => TenantType::State,
        'status' => TenantStatus::Active,
        'plan' => 'state',
        'contact_email' => 'kogi@remp.com.ng',
    ]);
    RoleSeeder::seedRolesForTenant($kogiTenant->id);

    $stateAdmin = User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $state->id,
        'name' => 'Kogi State Admin',
        'email' => 'kogiadmin@remp.com.ng',
        'password' => bcrypt('password'),
        'status' => UserStatus::Active,
    ]);
    setPermissionsTeamId($kogiTenant->id);
    $stateAdmin->assignRole(UserRole::StateAdmin->value);

    $this->actingAs($stateAdmin)
        ->get('/map')
        ->assertOk()
        ->assertSee('National GIS Electrification Map')
        ->assertSee('Kogi (KG)');
});
