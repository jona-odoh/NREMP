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
use Database\Seeders\GeoBoundarySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed([StateSeeder::class, RoleSeeder::class, GeoBoundarySeeder::class]);
    app(TenantContext::class)->clear();
});

it('returns 37 states on national view, filters communities by viewport bounds, and returns empty outside Nigeria', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    RoleSeeder::seedRolesForTenant($kogiTenant->id);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);

    $inside = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $ward->id,
        'name' => 'Inside Bounds Village', 'slug' => 'inside-bounds', 'latitude' => 7.55, 'longitude' => 6.23,
    ]);
    Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $ward->id,
        'name' => 'Outside Bounds Village', 'slug' => 'outside-bounds', 'latitude' => 11.80, 'longitude' => 12.90,
    ]);

    $stateAdmin = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    setPermissionsTeamId($kogiTenant->id);
    $stateAdmin->assignRole(UserRole::StateAdmin->value);

    Sanctum::actingAs($stateAdmin);

    // 1. National view returns 37 states
    $this->getJson('/api/v1/map/national')
        ->assertOk()
        ->assertJsonCount(37, 'states');

    // 2. Viewport bounds returns only community inside bounds
    $this->getJson('/api/v1/map/communities?north=8.0&south=7.0&east=7.0&west=6.0')
        ->assertOk()
        ->assertJsonCount(1, 'communities')
        ->assertJsonPath('communities.0.id', $inside->id);

    // 3. Bounds outside Nigeria returns empty
    $this->getJson('/api/v1/map/communities?north=52.0&south=50.0&east=1.0&west=-1.0')
        ->assertOk()
        ->assertJsonCount(0, 'communities');
});
