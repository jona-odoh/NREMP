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
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed([StateSeeder::class, RoleSeeder::class]);
    app(TenantContext::class)->clear();
});

it('isolates map communities across tenants and enforces LGA Officer assigned_lga_ids', function (): void {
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
    $okeneWard = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $idahWard = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $idah->id, 'name' => 'Ede', 'slug' => 'ede',
    ]);

    $okeneCommunity = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $okeneWard->id,
        'name' => 'Okene Map Village', 'slug' => 'okene-map-village', 'latitude' => 7.55, 'longitude' => 6.23,
    ]);
    $idahCommunity = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $idah->id, 'ward_id' => $idahWard->id,
        'name' => 'Idah Map Village', 'slug' => 'idah-map-village', 'latitude' => 7.11, 'longitude' => 6.73,
    ]);

    // 1. Niger user sees ZERO Kogi communities
    $nigerAdmin = User::factory()->create(['tenant_id' => $nigerTenant->id, 'state_id' => $niger->id]);
    setPermissionsTeamId($nigerTenant->id);
    $nigerAdmin->assignRole(UserRole::StateAdmin->value);

    Sanctum::actingAs($nigerAdmin);
    $this->getJson('/api/v1/map/communities?north=10.0&south=6.0&east=9.0&west=5.0')
        ->assertOk()
        ->assertJsonCount(0, 'communities');

    // 2. LGA Officer in Okene sees only Okene, gets 403 on Idah detail
    $okeneOfficer = User::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id,
        'lga_id' => $okene->id, 'assigned_lga_ids' => [$okene->id],
    ]);
    setPermissionsTeamId($kogiTenant->id);
    $okeneOfficer->assignRole(UserRole::LgaOfficer->value);

    Sanctum::actingAs($okeneOfficer);
    $this->getJson('/api/v1/map/communities?north=10.0&south=6.0&east=9.0&west=5.0')
        ->assertOk()
        ->assertJsonCount(1, 'communities')
        ->assertJsonPath('communities.0.id', $okeneCommunity->id);

    $this->getJson("/api/v1/map/community/{$idahCommunity->id}")
        ->assertForbidden();
});
