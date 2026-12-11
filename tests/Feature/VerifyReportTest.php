<?php

use App\Actions\VerifyPublicReport;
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

it('allows LGA Officer to verify assigned LGA report, blocks unassigned LGA, and blocks re-verifying already verified report', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    RoleSeeder::seedRolesForTenant($kogiTenant->id);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $idah = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Idah', 'slug' => 'idah',
    ]);

    $okeneReport = PublicReport::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id,
        'ward_id' => null, 'community_id' => null, 'community_name' => 'Okene Village',
        'status' => ReportStatus::Pending,
    ]);
    $idahReport = PublicReport::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $idah->id,
        'ward_id' => null, 'community_id' => null, 'community_name' => 'Idah Village',
        'status' => ReportStatus::Pending,
    ]);

    $officer = User::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id,
        'lga_id' => $okene->id, 'assigned_lga_ids' => [$okene->id],
    ]);
    setPermissionsTeamId($kogiTenant->id);
    $officer->assignRole(UserRole::LgaOfficer->value);

    $action = app(VerifyPublicReport::class);

    // 1. Verify assigned LGA report
    $verified = $action->execute($officer, $okeneReport, 'Confirmed on site with ward head.');

    expect($verified->status)->toBe(ReportStatus::Verified)
        ->and($verified->verified_by)->toBe($officer->id)
        ->and($verified->verified_at)->not->toBeNull();

    $log = VerificationLog::withoutGlobalScope(TenantScope::class)
        ->where('public_report_id', $okeneReport->id)
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->action)->toBe(VerificationAction::Verified)
        ->and($log->from_status)->toBe('pending')
        ->and($log->to_status)->toBe('verified');

    // 2. Unassigned LGA -> 403 AuthorizationException
    expect(fn () => $action->execute($officer, $idahReport, 'Trying unassigned LGA'))
        ->toThrow(AuthorizationException::class);

    // 3. Re-verifying already verified report -> ValidationException
    expect(fn () => $action->execute($officer, $verified, 'Double verify'))
        ->toThrow(ValidationException::class);
});
