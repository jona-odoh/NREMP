<?php

use App\Enums\PriorityNeed;
use App\Enums\SettlementDensity;
use App\Enums\SolutionType;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\PublicReport;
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

it('evaluates all 6 recommendation decision-tree branches accurately and always returns a distinct alternative', function (): void {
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
        'name' => 'Rule Test Village', 'slug' => 'rule-test-village',
    ]);
    $user = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $kogi->id]);
    $service = app(RecommendationService::class);

    // 1. Grid <5km + demand 30kW + 200 HH -> grid_extension_assessment
    $a1 = Assessment::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'assessor_id' => $user->id,
        'households' => 200, 'total_demand_kw' => 30.0, 'daily_energy_kwh' => 120.0,
    ]);
    $v1 = FieldVisit::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'collector_id' => $user->id, 'grid_distance_km' => 3.5,
    ]);
    $r1 = $service->evaluate($a1, $v1);
    expect($r1['solution_type'])->toBe(SolutionType::GridExtensionAssessment)
        ->and($r1['alternative_solution_type'])->not->toBe($r1['solution_type']);

    // 2. Households 20 + demand 3kW -> solar_home_system
    $a2 = Assessment::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'assessor_id' => $user->id,
        'households' => 20, 'total_demand_kw' => 3.0, 'daily_energy_kwh' => 12.0,
    ]);
    $r2 = $service->evaluate($a2);
    expect($r2['solution_type'])->toBe(SolutionType::SolarHomeSystem)
        ->and($r2['alternative_solution_type'])->not->toBe($r2['solution_type']);

    // 3. Dispersed + 80 HH -> solar_home_system
    $a3 = Assessment::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'assessor_id' => $user->id,
        'households' => 80, 'total_demand_kw' => 12.0, 'daily_energy_kwh' => 48.0,
    ]);
    $v3 = FieldVisit::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'collector_id' => $user->id,
        'settlement_density' => SettlementDensity::Dispersed, 'grid_distance_km' => 20.0,
    ]);
    $r3 = $service->evaluate($a3, $v3);
    expect($r3['solution_type'])->toBe(SolutionType::SolarHomeSystem);

    // 4. Clustered + 150 HH + 60kW -> solar_hybrid_mini_grid
    $a4 = Assessment::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'assessor_id' => $user->id,
        'households' => 150, 'total_demand_kw' => 60.0, 'daily_energy_kwh' => 240.0,
    ]);
    $v4 = FieldVisit::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'collector_id' => $user->id,
        'settlement_density' => SettlementDensity::Clustered, 'grid_distance_km' => 25.0,
    ]);
    $r4 = $service->evaluate($a4, $v4);
    expect($r4['solution_type'])->toBe(SolutionType::SolarHybridMiniGrid)
        ->and($r4['alternative_solution_type'])->not->toBe($r4['solution_type']);

    // 5. Small (<80 HH) + school + <15kW -> institutional_solar
    $a5 = Assessment::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'assessor_id' => $user->id,
        'households' => 60, 'total_demand_kw' => 10.0, 'daily_energy_kwh' => 40.0,
    ]);
    $v5 = FieldVisit::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'collector_id' => $user->id,
        'settlement_density' => SettlementDensity::Clustered, 'has_school_verified' => true, 'grid_distance_km' => 15.0,
    ]);
    $r5 = $service->evaluate($a5, $v5);
    expect($r5['solution_type'])->toBe(SolutionType::InstitutionalSolar);

    // 6. Priority water_pumping + <150 HH -> solar_water_pumping
    $a6 = Assessment::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'assessor_id' => $user->id,
        'households' => 120, 'total_demand_kw' => 25.0, 'daily_energy_kwh' => 100.0,
    ]);
    $rep6 = PublicReport::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'priority_need' => PriorityNeed::WaterPumping,
    ]);
    $r6 = $service->evaluate($a6, null, $rep6);
    expect($r6['solution_type'])->toBe(SolutionType::SolarWaterPumping)
        ->and($r6['alternative_solution_type'])->not->toBe($r6['solution_type']);
});
