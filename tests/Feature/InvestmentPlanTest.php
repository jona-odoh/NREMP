<?php

use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\CostEstimate;
use App\Models\CostTemplate;
use App\Models\Lga;
use App\Models\Recommendation;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Services\InvestmentPlanService;
use App\Services\PrioritisationService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('investment plan with 100M budget cap selects first 2 communities (30M + 40M = 70M) and excludes 3rd (50M)', function () {
    $state = State::factory()->create(['code' => 'KG']);
    $tenant = Tenant::factory()->create(['state_id' => $state->id, 'slug' => 'kogi']);
    RoleSeeder::seedRolesForTenant($tenant->id);

    $admin = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
    setPermissionsTeamId($tenant->id);
    $admin->assignRole(UserRole::StateAdmin->value);

    $lga = Lga::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
    $ward = Ward::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id, 'lga_id' => $lga->id]);
    $template = CostTemplate::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id, 'is_default' => true]);

    // Create 3 communities with distinct scores so rank order is deterministic: #1=30M, #2=40M, #3=50M
    $configs = [
        ['name' => 'Rank One', 'frd' => 95.0, 'hh' => 400, 'capex' => 30_000_000],
        ['name' => 'Rank Two', 'frd' => 80.0, 'hh' => 350, 'capex' => 40_000_000],
        ['name' => 'Rank Three', 'frd' => 60.0, 'hh' => 300, 'capex' => 50_000_000],
    ];

    foreach ($configs as $cfg) {
        $community = Community::factory()->create([
            'tenant_id' => $tenant->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'ward_id' => $ward->id,
            'name' => $cfg['name'],
        ]);
        $assessment = Assessment::factory()->create([
            'tenant_id' => $tenant->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'ward_id' => $ward->id,
            'community_id' => $community->id,
            'assessor_id' => $admin->id,
            'households' => $cfg['hh'],
            'frd_score' => $cfg['frd'],
        ]);
        $rec = Recommendation::factory()->create([
            'tenant_id' => $tenant->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'ward_id' => $ward->id,
            'community_id' => $community->id,
            'assessment_id' => $assessment->id,
            'recommender_id' => $admin->id,
            'feasibility_score' => 85.0,
        ]);
        CostEstimate::factory()->create([
            'tenant_id' => $tenant->id,
            'recommendation_id' => $rec->id,
            'cost_template_id' => $template->id,
            'grand_total' => $cfg['capex'],
            'cost_per_household' => round($cfg['capex'] / $cfg['hh'], 2),
        ]);
    }

    $prioritisationService = app(PrioritisationService::class);
    $run = $prioritisationService->createRun($admin, [
        'name' => 'Kogi Budget Test Run',
        'scope' => 'state',
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
    ]);

    $planService = app(InvestmentPlanService::class);
    $plan = $planService->createPlanFromRun($admin, $run, [
        'name' => 'Kogi 2027 Phase 1 Plan',
        'plan_year' => 2027,
        'budget_cap' => 100_000_000,
    ]);

    expect($plan->total_selected)->toBe(2)
        ->and((float) $plan->total_capex)->toBe(70_000_000.0)
        ->and($plan->total_households)->toBe(750)
        ->and($plan->items)->toHaveCount(2)
        ->and($plan->items->pluck('phase')->all())->toBe([1, 2]);
});
