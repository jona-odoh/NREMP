<?php

use App\Enums\UserRole;
use App\Models\Community;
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

it('restricts an LGA Officer in Okene from accessing or verifying Idah data unless assigned', function (): void {
    $kogiState = State::query()->where('code', 'KG')->firstOrFail();
    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogiState->id]);
    RoleSeeder::seedRolesForTenant($kogiTenant->id);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
        'name' => 'Okene',
        'slug' => 'okene',
    ]);
    $idah = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
        'name' => 'Idah',
        'slug' => 'idah',
    ]);

    $okeneWard = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
        'lga_id' => $okene->id,
        'name' => 'Bariki',
        'slug' => 'bariki',
    ]);
    $idahWard = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
        'lga_id' => $idah->id,
        'name' => 'Ede',
        'slug' => 'ede',
    ]);

    $okeneCommunity = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
        'lga_id' => $okene->id,
        'ward_id' => $okeneWard->id,
        'name' => 'Okene Community',
        'slug' => 'okene-community',
    ]);
    $idahCommunity = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
        'lga_id' => $idah->id,
        'ward_id' => $idahWard->id,
        'name' => 'Idah Community',
        'slug' => 'idah-community',
    ]);

    $okeneOfficer = User::factory()->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
        'lga_id' => $okene->id,
        'assigned_lga_ids' => [$okene->id],
    ]);
    setPermissionsTeamId($kogiTenant->id);
    $okeneOfficer->assignRole(UserRole::LgaOfficer->value);

    // Allowed in Okene
    expect($okeneOfficer->can('view', $okene))->toBeTrue()
        ->and($okeneOfficer->can('verify', $okene))->toBeTrue()
        ->and($okeneOfficer->can('verify', $okeneCommunity))->toBeTrue();

    // Denied in Idah
    expect($okeneOfficer->can('view', $idah))->toBeFalse()
        ->and($okeneOfficer->can('verify', $idah))->toBeFalse()
        ->and($okeneOfficer->can('verify', $idahCommunity))->toBeFalse();

    // Once Idah is explicitly assigned, access is granted
    $okeneOfficer->update(['assigned_lga_ids' => [$okene->id, $idah->id]]);
    $okeneOfficer->refresh();

    expect($okeneOfficer->can('verify', $idahCommunity))->toBeTrue();
});

it('prevents a State Admin from creating tenants while allowing Federal Super Admin', function (): void {
    $kogiState = State::query()->where('code', 'KG')->firstOrFail();
    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogiState->id]);
    RoleSeeder::seedRolesForTenant($kogiTenant->id);

    $stateAdmin = User::factory()->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
    ]);
    setPermissionsTeamId($kogiTenant->id);
    $stateAdmin->assignRole(UserRole::StateAdmin->value);

    $superAdmin = User::factory()->create(['tenant_id' => null]);
    setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);
    $superAdmin->assignRole(UserRole::SuperAdmin->value);

    expect($stateAdmin->can('create', Tenant::class))->toBeFalse()
        ->and($superAdmin->can('create', Tenant::class))->toBeTrue();

    $this->actingAs($stateAdmin)
        ->get(route('platform.tenants.create'))
        ->assertForbidden();

    $this->actingAs($superAdmin)
        ->get(route('platform.tenants.create'))
        ->assertOk();
});
