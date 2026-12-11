<?php

use App\Enums\RecommendationStatus;
use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\CostingService;
use App\Services\RecommendationService;
use App\Services\TenantContext;
use Database\Seeders\CostTemplateSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;

beforeEach(function (): void {
    $this->seed([StateSeeder::class, RoleSeeder::class, CostTemplateSeeder::class]);
    app(TenantContext::class)->clear();
});

it('supersedes prior active recommendation and cost estimate when regenerated for the same assessment', function (): void {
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
        'name' => 'Supersede Rec Village', 'slug' => 'supersede-rec-village',
    ]);
    $analyst = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $kogi->id]);
    setPermissionsTeamId($tenant->id);
    $analyst->assignRole(UserRole::EnergyAnalyst->value);

    $assessment = Assessment::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'assessor_id' => $analyst->id,
        'households' => 150, 'total_demand_kw' => 60.0, 'daily_energy_kwh' => 240.0,
    ]);

    $service = app(RecommendationService::class);
    $costing = app(CostingService::class);

    $first = $service->generate($analyst, $assessment);
    $second = $service->generate($analyst, $assessment);

    expect($first['recommendation']->fresh()->status)->toBe(RecommendationStatus::Superseded)
        ->and($first['recommendation']->fresh()->superseded_by)->toBe($second['recommendation']->id)
        ->and($second['recommendation']->status)->toBe(RecommendationStatus::Generated);

    // Creating a second cost estimate for the same recommendation supersedes the first estimate
    $newEstimate = $costing->createEstimate($second['recommendation']);

    expect($second['cost_estimate']->fresh()->status)->toBe(RecommendationStatus::Superseded)
        ->and($second['cost_estimate']->fresh()->superseded_by)->toBe($newEstimate->id)
        ->and($newEstimate->status)->toBe(RecommendationStatus::Generated);
});
