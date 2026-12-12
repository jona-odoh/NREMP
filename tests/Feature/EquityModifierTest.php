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
use App\Services\PrioritisationService;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('national equity modifier boosts lowest electrification quartile states by +5 and caps total at 100', function () {
    $service = app(PrioritisationService::class);

    // Pure cap test
    $capped = $service->scoreCommunity([
        'frd_score' => 100,
        'households' => 1000,
        'institution_types_count' => 6,
        'cost_per_household' => 0,
        'feasibility_score' => 100,
    ], [], 5.0);
    expect($capped['total_score'])->toBe(100.0)
        ->and($capped['equity_bonus'])->toBe(5.0);

    // Create 4 states with distinct electrification rates so bottom 25% = lowest 1 state
    $lowState = State::factory()->create(['code' => 'LW', 'electrification_rate' => 18.0]);
    $midState1 = State::factory()->create(['code' => 'M1', 'electrification_rate' => 45.0]);
    $midState2 = State::factory()->create(['code' => 'M2', 'electrification_rate' => 62.0]);
    $highState = State::factory()->create(['code' => 'HI', 'electrification_rate' => 88.0]);

    $tenantLow = Tenant::factory()->create(['state_id' => $lowState->id, 'slug' => 'lowstate']);
    $tenantHigh = Tenant::factory()->create(['state_id' => $highState->id, 'slug' => 'highstate']);

    RoleSeeder::seedRolesForTenant($tenantLow->id);
    RoleSeeder::seedRolesForTenant($tenantHigh->id);
    RoleSeeder::seedFederalRoles();

    $federal = User::factory()->create(['tenant_id' => null, 'state_id' => null]);
    setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);
    $federal->assignRole(UserRole::SuperAdmin->value);

    $template = CostTemplate::factory()->create(['tenant_id' => null, 'state_id' => null, 'is_default' => true]);

    foreach ([[$tenantLow, $lowState], [$tenantHigh, $highState]] as [$tenant, $state]) {
        $lga = Lga::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
        $ward = Ward::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id, 'lga_id' => $lga->id]);
        $community = Community::factory()->create([
            'tenant_id' => $tenant->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'ward_id' => $ward->id,
        ]);
        $assessment = Assessment::factory()->create([
            'tenant_id' => $tenant->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'ward_id' => $ward->id,
            'community_id' => $community->id,
            'assessor_id' => $federal->id,
            'households' => 400,
            'frd_score' => 70.0,
        ]);
        $rec = Recommendation::factory()->create([
            'tenant_id' => $tenant->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'ward_id' => $ward->id,
            'community_id' => $community->id,
            'assessment_id' => $assessment->id,
            'recommender_id' => $federal->id,
            'feasibility_score' => 80.0,
        ]);
        CostEstimate::factory()->create([
            'tenant_id' => $tenant->id,
            'recommendation_id' => $rec->id,
            'cost_template_id' => $template->id,
            'grand_total' => 20_000_000,
            'cost_per_household' => 50_000,
        ]);
    }

    // 1. National run with equity ON
    $nationalRun = $service->createRun($federal, [
        'name' => 'National Equity Test',
        'scope' => 'national',
        'equity_modifier_enabled' => true,
        'equity_boost_value' => 5.0,
    ]);

    $lowEntry = $nationalRun->entries->firstWhere('state_id', $lowState->id);
    $highEntry = $nationalRun->entries->firstWhere('state_id', $highState->id);

    expect((float) $lowEntry->equity_bonus)->toBe(5.0)
        ->and((float) $highEntry->equity_bonus)->toBe(0.0)
        ->and((float) $lowEntry->total_score)->toBe((float) $highEntry->total_score + 5.0);

    // 2. Within-State run forces equity OFF even if requested true
    $stateAdmin = User::factory()->create(['tenant_id' => $tenantLow->id, 'state_id' => $lowState->id]);
    setPermissionsTeamId($tenantLow->id);
    $stateAdmin->assignRole(UserRole::StateAdmin->value);

    $stateRun = $service->createRun($stateAdmin, [
        'name' => 'State Run No Equity',
        'scope' => 'state',
        'tenant_id' => $tenantLow->id,
        'state_id' => $lowState->id,
        'equity_modifier_enabled' => true,
        'equity_boost_value' => 5.0,
    ]);

    expect($stateRun->equity_modifier_enabled)->toBeFalse()
        ->and((float) $stateRun->entries->first()->equity_bonus)->toBe(0.0);
});
