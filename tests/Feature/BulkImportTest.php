<?php

use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\BulkImportService;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function (): void {
    $this->seed(StateSeeder::class);
    $this->seed(RoleSeeder::class);
    app(TenantContext::class)->clear();
});

it('imports valid Excel rows as submitted visits, skips duplicates, and reports future dates and invalid rows', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    RoleSeeder::seedRolesForTenant($kogiTenant->id);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $community = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $ward->id,
        'name' => 'Abuga Village', 'slug' => 'abuga-village',
    ]);

    $collector = User::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id,
        'lga_id' => $okene->id, 'assigned_lga_ids' => [$okene->id],
    ]);
    setPermissionsTeamId($kogiTenant->id);
    $collector->assignRole(UserRole::FieldCollector->value);

    // Build an in-test .xlsx workbook
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([
        ['State', 'LGA', 'Ward', 'Community', 'Visit Date', 'Households Counted', 'Has School', 'Has Health Centre', 'Has Water Pump', 'Has Market', 'Grid Distance Km', 'Settlement Density', 'Terrain', 'Security Status', 'Notes'],
        ['Kogi', 'Okene', 'Bariki', 'Abuga Village', now()->toDateString(), 410, 'Yes', 'Yes', 'No', 'Yes', 8.5, 'clustered', 'flat', 'safe', 'Valid row 1'],
        ['Kogi', 'Okene', 'Bariki', 'Abuga Village', now()->toDateString(), 410, 'Yes', 'Yes', 'No', 'Yes', 8.5, 'clustered', 'flat', 'safe', 'Duplicate row'],
        ['Kogi', 'Okene', 'Bariki', 'Abuga Village', now()->addDays(5)->toDateString(), 410, 'Yes', 'No', 'No', 'No', 0, 'clustered', 'flat', 'safe', 'Future date row'],
        ['Kogi', 'Okene', 'Bariki', 'Unknown Village', now()->toDateString(), 100, 'No', 'No', 'No', 'No', 0, 'clustered', 'flat', 'safe', 'Missing community'],
    ]);

    $tempPath = storage_path('framework/testing-bulk-import.xlsx');
    (new Xlsx($spreadsheet))->save($tempPath);

    try {
        $result = app(BulkImportService::class)->importFile($tempPath, $collector, $kogiTenant->id);

        expect($result['total'])->toBe(4)
            ->and($result['created'])->toBe(1)
            ->and($result['skipped'])->toBe(1)
            ->and($result['errors'])->toHaveCount(2);

        $visit = FieldVisit::withoutGlobalScope(TenantScope::class)->firstOrFail();
        expect($visit->visit_status)->toBe(VisitStatus::Submitted)
            ->and($visit->community_id)->toBe($community->id)
            ->and($visit->households_counted)->toBe(410);
    } finally {
        @unlink($tempPath);
    }
});
