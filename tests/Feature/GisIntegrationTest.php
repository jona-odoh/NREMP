<?php

use App\Enums\UserRole;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\AssessmentService;
use App\Services\GisService;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed([StateSeeder::class, RoleSeeder::class]);
    app(TenantContext::class)->clear();
});

it('returns real FRD from AssessmentService in GisService::getFrdForCommunity and Map API', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $tenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    RoleSeeder::seedRolesForTenant($tenant->id);

    $lga = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $community = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'name' => 'Real FRD Village', 'slug' => 'real-frd-village', 'latitude' => 7.55, 'longitude' => 6.23,
    ]);

    $analyst = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $kogi->id]);
    setPermissionsTeamId($tenant->id);
    $analyst->assignRole(UserRole::EnergyAnalyst->value);

    // Before assessment -> unassessed
    expect(app(GisService::class)->getFrdForCommunity($community)['level'])->toBe('unassessed');

    // Create high-need assessment -> critical FRD
    app(AssessmentService::class)->createAssessment($analyst, [
        'community_id' => $community->id,
        'households' => 600,
        'has_electricity' => false,
        'has_school' => true,
        'has_health_centre' => true,
        'outage_frequency' => 'daily',
        'appliances' => [
            ['name' => 'Mill', 'wattage' => 200, 'quantity_per_household' => 1, 'hours_per_day' => 5],
        ],
    ]);

    expect(app(GisService::class)->getFrdForCommunity($community))
        ->toMatchArray(['level' => 'critical', 'color' => '#E63946', 'ring' => 'verified']);

    Sanctum::actingAs($analyst);
    $this->getJson('/api/v1/map/communities?north=8.0&south=7.0&east=7.0&west=6.0')
        ->assertOk()
        ->assertJsonPath('communities.0.frd_level', 'critical')
        ->assertJsonPath('communities.0.frd_color', '#E63946');
});
