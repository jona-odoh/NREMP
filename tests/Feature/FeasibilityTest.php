<?php

use App\Enums\SecurityStatus;
use App\Enums\SettlementDensity;
use App\Enums\SolutionType;
use App\Enums\TerrainType;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\RecommendationService;
use App\Services\TenantContext;
use Database\Seeders\StateSeeder;

beforeEach(function (): void {
    $this->seed(StateSeeder::class);
    app(TenantContext::class)->clear();
});

it('deducts feasibility points for restricted security (-25), riverine terrain (-10), and dispersed mini-grid (-15)', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $tenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    $lga = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $community = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'name' => 'Feasibility Village', 'slug' => 'feasibility-village',
    ]);
    $user = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $kogi->id]);

    $assessment = Assessment::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'assessor_id' => $user->id,
        'households' => 150, 'total_demand_kw' => 60.0, 'daily_energy_kwh' => 240.0,
    ]);

    $visit = FieldVisit::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'collector_id' => $user->id,
        'security_status' => SecurityStatus::Restricted,
        'terrain' => TerrainType::Riverine,
        'settlement_density' => SettlementDensity::Dispersed,
        'grid_distance_km' => 20.0,
    ]);

    $eval = app(RecommendationService::class)->evaluate($assessment, $visit, null, SolutionType::SolarHybridMiniGrid);

    // 100 - 25 (restricted) - 10 (riverine) - 15 (dispersed + mini-grid) = 50.0
    expect($eval['feasibility'])->toBe(50.0);
});
