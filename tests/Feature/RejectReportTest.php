<?php

use App\Actions\RejectPublicReport;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\VerificationAction;
use App\Models\Lga;
use App\Models\PublicReport;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VerificationLog;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use App\Services\VerificationService;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    Queue::fake();
    $this->seed(StateSeeder::class);
    $this->seed(RoleSeeder::class);
    app(TenantContext::class)->clear();
});

it('requires rejection reason, logs rejection, and lets only State Admin reopen rejected report to pending', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    RoleSeeder::seedRolesForTenant($kogiTenant->id);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);

    $report = PublicReport::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id,
        'ward_id' => null, 'community_id' => null, 'community_name' => 'Test Village',
        'status' => ReportStatus::Pending,
    ]);

    $officer = User::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id,
        'lga_id' => $okene->id, 'assigned_lga_ids' => [$okene->id],
    ]);
    $stateAdmin = User::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id,
    ]);

    setPermissionsTeamId($kogiTenant->id);
    $officer->assignRole(UserRole::LgaOfficer->value);
    $stateAdmin->assignRole(UserRole::StateAdmin->value);

    $rejectAction = app(RejectPublicReport::class);
    $service = app(VerificationService::class);

    // Empty reason fails validation
    expect(fn () => $rejectAction->execute($officer, $report, '   '))
        ->toThrow(ValidationException::class);

    // Valid rejection
    $rejected = $rejectAction->execute($officer, $report, 'Duplicate test entry with invalid phone.');

    expect($rejected->status)->toBe(ReportStatus::Rejected);
    expect(VerificationLog::withoutGlobalScope(TenantScope::class)
        ->where('public_report_id', $report->id)
        ->where('action', VerificationAction::Rejected)
        ->exists())->toBeTrue();

    // LGA Officer cannot reopen
    expect(fn () => $service->reopenReport($officer, $rejected, 'Officer trying to reopen'))
        ->toThrow(AuthorizationException::class);

    // State Admin can reopen with note
    $reopened = $service->reopenReport($stateAdmin, $rejected, 'Community leader provided updated contact details.');
    expect($reopened->status)->toBe(ReportStatus::Pending);
});
