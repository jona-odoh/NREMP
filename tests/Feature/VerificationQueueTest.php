<?php

use App\Enums\UserRole;
use App\Models\Lga;
use App\Models\PublicReport;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;

beforeEach(function (): void {
    $this->seed(StateSeeder::class);
    $this->seed(RoleSeeder::class);
    app(TenantContext::class)->clear();
});

it('scopes verification queue to assigned LGAs for LGA Officer, empty for unassigned officer, full state for State Admin, and tenant-switched for Federal Super Admin', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $niger = State::query()->where('code', 'NG')->firstOrFail();

    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    $nigerTenant = Tenant::factory()->create(['slug' => 'niger', 'state_id' => $niger->id]);

    RoleSeeder::seedRolesForTenant($kogiTenant->id);
    RoleSeeder::seedRolesForTenant($nigerTenant->id);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $idah = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Idah', 'slug' => 'idah',
    ]);
    $bida = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'name' => 'Bida', 'slug' => 'bida',
    ]);

    PublicReport::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id,
        'ward_id' => null, 'community_id' => null, 'community_name' => 'Okene Report Village',
        'tracking_code' => 'NG-KG-2026-000101',
    ]);
    PublicReport::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $idah->id,
        'ward_id' => null, 'community_id' => null, 'community_name' => 'Idah Report Village',
        'tracking_code' => 'NG-KG-2026-000102',
    ]);
    PublicReport::factory()->create([
        'tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'lga_id' => $bida->id,
        'ward_id' => null, 'community_id' => null, 'community_name' => 'Bida Report Village',
        'tracking_code' => 'NG-NG-2026-000103',
    ]);

    // 1. LGA Officer assigned only to Okene
    $okeneOfficer = User::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id,
        'lga_id' => $okene->id, 'assigned_lga_ids' => [$okene->id],
    ]);
    setPermissionsTeamId($kogiTenant->id);
    $okeneOfficer->assignRole(UserRole::LgaOfficer->value);

    $this->actingAs($okeneOfficer)
        ->get('/kogi/field/queue')
        ->assertOk()
        ->assertSee('NG-KG-2026-000101')
        ->assertDontSee('NG-KG-2026-000102')
        ->assertDontSee('NG-NG-2026-000103');

    // 2. LGA Officer with NO assigned LGAs sees empty state
    $unassignedOfficer = User::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id,
        'lga_id' => null, 'assigned_lga_ids' => [],
    ]);
    setPermissionsTeamId($kogiTenant->id);
    $unassignedOfficer->assignRole(UserRole::LgaOfficer->value);

    $this->actingAs($unassignedOfficer)
        ->get('/kogi/field/queue')
        ->assertOk()
        ->assertSee('You have no assigned LGAs. Contact your State Admin.')
        ->assertDontSee('NG-KG-2026-000101');

    // 3. State Admin sees all Kogi LGAs, not Niger
    $stateAdmin = User::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id,
    ]);
    setPermissionsTeamId($kogiTenant->id);
    $stateAdmin->assignRole(UserRole::StateAdmin->value);

    $this->actingAs($stateAdmin)
        ->get('/kogi/field/queue')
        ->assertOk()
        ->assertSee('NG-KG-2026-000101')
        ->assertSee('NG-KG-2026-000102')
        ->assertDontSee('NG-NG-2026-000103');

    // 4. Federal Super Admin can switch between Kogi and Niger queues
    auth()->logout();
    app(TenantContext::class)->clear();
    $superAdmin = User::factory()->create(['tenant_id' => null]);
    setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);
    $superAdmin->assignRole(UserRole::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->get('/niger/field/queue')
        ->assertOk()
        ->assertSee('NG-NG-2026-000103')
        ->assertDontSee('NG-KG-2026-000101');
});
