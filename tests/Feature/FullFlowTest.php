<?php

use App\Actions\CreatePublicReport;
use App\Enums\ReportExportFormat;
use App\Enums\ReportExportStatus;
use App\Enums\ReportExportType;
use App\Enums\UserRole;
use App\Models\Appliance;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Services\AssessmentService;
use App\Services\FieldCollectionService;
use App\Services\InvestmentPlanService;
use App\Services\PrioritisationService;
use App\Services\RecommendationService;
use App\Services\ReportService;
use App\Services\VerificationService;
use Database\Seeders\CostTemplateSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('REMP v2.0 full end-to-end flow: Tenant -> Report -> Verify -> Visit -> Verify -> Assessment -> Recommendation+Cost -> Prioritisation -> Plan -> Community Dossier PDF', function () {
    Storage::fake('public');

    $this->seed(RoleSeeder::class);
    $this->seed(CostTemplateSeeder::class);
    $led = Appliance::factory()->create([
        'tenant_id' => null,
        'name' => 'LED Bulb',
        'wattage' => 15,
        'typical_hours_per_day' => 6.0,
    ]);

    // 1. Create State + Tenant + Geography + Roles + Actors
    $state = State::factory()->create(['code' => 'KG', 'name' => 'Kogi']);
    $tenant = Tenant::factory()->create(['state_id' => $state->id, 'slug' => 'kogi', 'name' => 'Kogi State']);
    RoleSeeder::seedRolesForTenant($tenant->id);

    $lga = Lga::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id, 'name' => 'Okene']);
    $ward = Ward::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id, 'lga_id' => $lga->id, 'name' => 'Bariki']);
    $community = Community::factory()->create([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'lga_id' => $lga->id,
        'ward_id' => $ward->id,
        'name' => 'Obehira Full Flow Village',
        'estimated_households' => 350,
    ]);

    setPermissionsTeamId($tenant->id);

    $stateAdmin = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
    $stateAdmin->assignRole(UserRole::StateAdmin->value);

    $lgaOfficer = User::factory()->create([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'lga_id' => $lga->id,
        'assigned_lga_ids' => [$lga->id],
    ]);
    $lgaOfficer->assignRole(UserRole::LgaOfficer->value);

    $collector = User::factory()->create([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'assigned_lga_ids' => [$lga->id],
    ]);
    $collector->assignRole(UserRole::FieldCollector->value);

    $analyst = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
    $analyst->assignRole(UserRole::EnergyAnalyst->value);

    // 2. Public Report (Step 2)
    $reportResult = app(CreatePublicReport::class)->execute([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'lga_id' => $lga->id,
        'ward_id' => $ward->id,
        'community_id' => $community->id,
        'reporter_name' => 'Chief Musa',
        'reporter_phone' => '08031234567',
        'reporter_type' => 'community_leader',
        'has_electricity' => false,
        'electricity_source' => 'none',
        'outage_frequency' => 'daily',
        'main_challenge' => 'Complete lack of grid access affecting clinic and school.',
        'priority_need' => 'health_centre',
        'households_affected' => 350,
        'has_school' => true,
        'has_health_centre' => true,
        'has_water_pump' => true,
        'has_market' => true,
    ]);
    $report = $reportResult['report'];

    // 3. Verify Public Report (Step 3 — LGA Officer)
    $verifiedReport = app(VerificationService::class)->verifyReport($lgaOfficer, $report, 'Confirmed by LGA desk.');

    // 4. Create & Submit Field Visit (Step 3 — Field Collector)
    $fieldService = app(FieldCollectionService::class);
    $visit = $fieldService->createVisit($collector, [
        'state_id' => $state->id,
        'lga_id' => $lga->id,
        'ward_id' => $ward->id,
        'community_id' => $community->id,
        'public_report_id' => $verifiedReport->id,
        'visit_date' => now()->toDateString(),
        'households_counted' => 360,
        'has_school_verified' => true,
        'has_health_centre_verified' => true,
        'has_water_pump_verified' => true,
        'has_market_verified' => true,
        'has_grid_nearby' => false,
        'grid_distance_km' => 14.0,
        'settlement_density' => 'clustered',
        'terrain' => 'flat',
        'security_status' => 'safe',
        'access_road' => 'good',
    ]);
    $submittedVisit = $fieldService->submitVisit($collector, $visit);

    // 5. Verify Field Visit (Step 3 — LGA Officer)
    $verifiedVisit = app(VerificationService::class)->verifyVisit($lgaOfficer, $submittedVisit, 'Field photos and counts verified.');

    // 6. Energy Needs Assessment (Step 5 — Energy Analyst)
    $assessment = app(AssessmentService::class)->createAssessment($analyst, [
        'community_id' => $community->id,
        'field_visit_id' => $verifiedVisit->id,
        'public_report_id' => $verifiedReport->id,
        'households' => 360,
        'settlement_density' => 'clustered',
        'has_electricity' => false,
        'outage_frequency' => 'daily',
        'has_school' => true,
        'has_health_centre' => true,
        'has_water_pump' => true,
        'has_market' => true,
        'appliances' => [
            ['appliance_id' => $led->id, 'name' => $led->name, 'wattage' => 15, 'quantity_per_household' => 4, 'hours_per_day' => 6.0],
        ],
    ]);

    // 7. Recommendation + Cost Estimate (Step 6 — Energy Analyst)
    $recBundle = app(RecommendationService::class)->generate($analyst, $assessment);
    $recommendation = $recBundle['recommendation'];
    $costEstimate = $recBundle['cost_estimate'];

    // 8. Prioritisation Run (Step 7 — State Admin)
    $run = app(PrioritisationService::class)->createRun($stateAdmin, [
        'name' => 'Kogi Full Flow 2027 Run',
        'scope' => 'state',
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
    ]);
    $publishedRun = app(PrioritisationService::class)->publishRun($stateAdmin, $run);

    // 9. Investment Plan (Step 7 — State Admin)
    $plan = app(InvestmentPlanService::class)->createPlanFromRun($stateAdmin, $publishedRun, [
        'name' => 'Kogi Full Flow 2027 Plan',
        'plan_year' => 2027,
    ]);

    // 10. Community Dossier PDF (Step 7 — State Admin)
    $dossier = app(ReportService::class)->queueExport(
        $stateAdmin,
        ReportExportType::CommunityDossier,
        ReportExportFormat::Pdf,
        $community->id,
        ['tenant_id' => $tenant->id],
        true,
    );

    // Assert full end-to-end linkage chain is intact
    expect($verifiedReport->community_id)->toBe($community->id)
        ->and($verifiedVisit->community_id)->toBe($community->id)
        ->and($verifiedVisit->public_report_id)->toBe($verifiedReport->id)
        ->and($assessment->community_id)->toBe($community->id)
        ->and($assessment->field_visit_id)->toBe($verifiedVisit->id)
        ->and($recommendation->community_id)->toBe($community->id)
        ->and($recommendation->assessment_id)->toBe($assessment->id)
        ->and($costEstimate->recommendation_id)->toBe($recommendation->id)
        ->and((float) $costEstimate->grand_total)->toBeGreaterThan(0.0)
        ->and($publishedRun->entries)->toHaveCount(1)
        ->and($publishedRun->entries->first()->community_id)->toBe($community->id)
        ->and($plan->items)->toHaveCount(1)
        ->and($plan->items->first()->community_id)->toBe($community->id)
        ->and($dossier->status)->toBe(ReportExportStatus::Completed);

    Storage::disk('public')->assertExists($dossier->file_path);
});
