<?php

use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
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
    $okeneWard = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $okeneComm = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $okeneWard->id,
        'name' => 'Okene Visit Village', 'slug' => 'okene-visit-village',
    ]);

    $idah = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Idah', 'slug' => 'idah',
    ]);
    $idahWard = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $idah->id, 'name' => 'Idah Ward', 'slug' => 'idah-ward',
    ]);
    $idahComm = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $idah->id, 'ward_id' => $idahWard->id,
        'name' => 'Idah Visit Village', 'slug' => 'idah-visit-village',
    ]);

    $bida = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'name' => 'Bida', 'slug' => 'bida',
    ]);
    $bidaWard = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'lga_id' => $bida->id, 'name' => 'Bida Ward', 'slug' => 'bida-ward',
    ]);
    $bidaComm = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'lga_id' => $bida->id, 'ward_id' => $bidaWard->id,
        'name' => 'Bida Visit Village', 'slug' => 'bida-visit-village',
    ]);

    $kogiCollector = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    $nigerCollector = User::factory()->create(['tenant_id' => $nigerTenant->id, 'state_id' => $niger->id]);

    FieldVisit::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id,
        'ward_id' => $okeneWard->id, 'community_id' => $okeneComm->id, 'collector_id' => $kogiCollector->id,
        'visit_status' => VisitStatus::Submitted,
    ]);
    FieldVisit::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $idah->id,
        'ward_id' => $idahWard->id, 'community_id' => $idahComm->id, 'collector_id' => $kogiCollector->id,
        'visit_status' => VisitStatus::Submitted,
    ]);
    FieldVisit::factory()->create([
        'tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'lga_id' => $bida->id,
        'ward_id' => $bidaWard->id, 'community_id' => $bidaComm->id, 'collector_id' => $nigerCollector->id,
        'visit_status' => VisitStatus::Submitted,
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
        ->assertSee('Okene Visit Village')
        ->assertDontSee('Idah Visit Village')
        ->assertDontSee('Bida Visit Village');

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
        ->assertDontSee('Okene Visit Village');

    // 3. State Admin sees all Kogi LGAs, not Niger
    $stateAdmin = User::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id,
    ]);
    setPermissionsTeamId($kogiTenant->id);
    $stateAdmin->assignRole(UserRole::StateAdmin->value);

    $this->actingAs($stateAdmin)
        ->get('/kogi/field/queue')
        ->assertOk()
        ->assertSee('Okene Visit Village')
        ->assertSee('Idah Visit Village')
        ->assertDontSee('Bida Visit Village');

    // 4. Federal Super Admin can switch between Kogi and Niger queues
    auth()->logout();
    app(TenantContext::class)->clear();
    $superAdmin = User::factory()->create(['tenant_id' => null]);
    setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);
    $superAdmin->assignRole(UserRole::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->get('/niger/field/queue')
        ->assertOk()
        ->assertSee('Bida Visit Village')
        ->assertDontSee('Okene Visit Village');
});
