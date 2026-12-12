<?php

use App\Enums\ReportExportFormat;
use App\Enums\ReportExportStatus;
use App\Enums\ReportExportType;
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
use App\Services\ReportService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Facades\Excel;

uses(RefreshDatabase::class);

test('community dossier PDF, anonymised partner pipeline Excel, and LGA report Excel generate cleanly', function () {
    Storage::fake('public');

    $state = State::factory()->create(['code' => 'KG', 'name' => 'Kogi']);
    $tenant = Tenant::factory()->create(['state_id' => $state->id, 'slug' => 'kogi', 'name' => 'Kogi State']);
    RoleSeeder::seedRolesForTenant($tenant->id);

    $admin = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
    setPermissionsTeamId($tenant->id);
    $admin->assignRole(UserRole::StateAdmin->value);

    $lga = Lga::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id, 'name' => 'Okene']);
    $ward = Ward::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id, 'lga_id' => $lga->id, 'name' => 'Bariki']);
    $community = Community::factory()->create([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'lga_id' => $lga->id,
        'ward_id' => $ward->id,
        'name' => 'Obehira',
    ]);
    $assessment = Assessment::factory()->create([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'lga_id' => $lga->id,
        'ward_id' => $ward->id,
        'community_id' => $community->id,
        'assessor_id' => $admin->id,
        'households' => 300,
        'frd_score' => 82.0,
    ]);
    $rec = Recommendation::factory()->create([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'lga_id' => $lga->id,
        'ward_id' => $ward->id,
        'community_id' => $community->id,
        'assessment_id' => $assessment->id,
        'recommender_id' => $admin->id,
    ]);
    $template = CostTemplate::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
    CostEstimate::factory()->create([
        'tenant_id' => $tenant->id,
        'recommendation_id' => $rec->id,
        'cost_template_id' => $template->id,
        'grand_total' => 45_000_000,
        'cost_per_household' => 150_000,
    ]);

    $run = app(PrioritisationService::class)->createRun($admin, [
        'name' => 'Kogi Report Test Run',
        'scope' => 'state',
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
    ]);

    $reportService = app(ReportService::class);

    // 1. Community Dossier PDF
    $dossier = $reportService->queueExport(
        $admin,
        ReportExportType::CommunityDossier,
        ReportExportFormat::Pdf,
        $community->id,
        ['tenant_id' => $tenant->id],
        true,
    );

    expect($dossier->error_message)->toBeNull()
        ->and($dossier->status)->toBe(ReportExportStatus::Completed)
        ->and($dossier->file_path)->not->toBeNull();
    Storage::disk('public')->assertExists($dossier->file_path);

    // 2. Partner Pipeline Excel (STRICT ANONYMISATION CHECK)
    $pipeline = $reportService->queueExport(
        $admin,
        ReportExportType::PartnerPipeline,
        ReportExportFormat::Xlsx,
        $run->id,
        ['tenant_id' => $tenant->id, 'anonymisation_confirmed' => true],
        true,
    );

    expect($pipeline->status)->toBe(ReportExportStatus::Completed);
    Storage::disk('public')->assertExists($pipeline->file_path);

    $sheets = Excel::toArray(new class implements Import {}, $pipeline->file_path, 'public');
    $headerBanner = (string) ($sheets[0][0][0] ?? '');
    $columns = array_map('strtolower', array_map('strval', $sheets[0][1] ?? []));

    expect($headerBanner)->toContain('Anonymised — No personal data')
        ->and($columns)->not->toContain('reporter_name')
        ->and($columns)->not->toContain('reporter_phone')
        ->and($columns)->not->toContain('reporter_email')
        ->and($columns)->toContain('community')
        ->and($columns)->toContain('priority rank');

    // 3. LGA Report Excel
    $lgaReport = $reportService->queueExport(
        $admin,
        ReportExportType::LgaReport,
        ReportExportFormat::Xlsx,
        $lga->id,
        ['tenant_id' => $tenant->id],
        true,
    );

    expect($lgaReport->error_message)->toBeNull()
        ->and($lgaReport->status)->toBe(ReportExportStatus::Completed);
    Storage::disk('public')->assertExists($lgaReport->file_path);

    $lgaSheets = Excel::toArray(new class implements Import {}, $lgaReport->file_path, 'public');
    expect($lgaSheets[0][1][1] ?? '')->toBe('Obehira');
});
