<?php

use App\Actions\CreateFieldVisit;
use App\Actions\SubmitFieldVisit;
use App\Actions\VerifyFieldVisit;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\FieldCollectionService;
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

it('enforces collector geography assignment, draft to submitted to verified lifecycle, and verified edit protection', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    RoleSeeder::seedRolesForTenant($kogiTenant->id);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $idah = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Idah', 'slug' => 'idah',
    ]);
    $okeneWard = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $okeneCommunity = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $okeneWard->id,
        'name' => 'Abuga Village', 'slug' => 'abuga-village',
    ]);
    $idahWard = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $idah->id, 'name' => 'Ede', 'slug' => 'ede',
    ]);
    $idahCommunity = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $idah->id, 'ward_id' => $idahWard->id,
        'name' => 'Ede Village', 'slug' => 'ede-village',
    ]);

    $collector = User::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id,
        'lga_id' => $okene->id, 'assigned_lga_ids' => [$okene->id],
    ]);
    $officer = User::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id,
        'lga_id' => $okene->id, 'assigned_lga_ids' => [$okene->id],
    ]);
    $stateAdmin = User::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id,
    ]);

    setPermissionsTeamId($kogiTenant->id);
    $collector->assignRole(UserRole::FieldCollector->value);
    $officer->assignRole(UserRole::LgaOfficer->value);
    $stateAdmin->assignRole(UserRole::StateAdmin->value);

    $createAction = app(CreateFieldVisit::class);
    $submitAction = app(SubmitFieldVisit::class);
    $verifyAction = app(VerifyFieldVisit::class);
    $fieldService = app(FieldCollectionService::class);

    // 1. Collector cannot create visit in unassigned LGA (Idah) -> 403
    expect(fn () => $createAction->execute($collector, [
        'state_id' => $kogi->id,
        'lga_id' => $idah->id,
        'ward_id' => $idahWard->id,
        'community_id' => $idahCommunity->id,
        'visit_date' => now()->toDateString(),
    ]))->toThrow(AuthorizationException::class);

    // 2. Collector creates Draft in Okene -> Submits -> Officer Verifies
    $draft = $createAction->execute($collector, [
        'state_id' => $kogi->id,
        'lga_id' => $okene->id,
        'ward_id' => $okeneWard->id,
        'community_id' => $okeneCommunity->id,
        'visit_date' => now()->toDateString(),
        'households_counted' => 310,
    ], submit: false);

    expect($draft->visit_status)->toBe(VisitStatus::Draft);

    $submitted = $submitAction->execute($collector, $draft);
    expect($submitted->visit_status)->toBe(VisitStatus::Submitted)
        ->and($submitted->submitted_at)->not->toBeNull();

    $verified = $verifyAction->execute($officer, $submitted, 'GPS and household count confirmed.');
    expect($verified->visit_status)->toBe(VisitStatus::Verified)
        ->and($verified->verified_by)->toBe($officer->id);

    // 3. Collector cannot edit verified visit
    expect(fn () => $fieldService->updateVisit($collector, $verified, ['households_counted' => 999]))
        ->toThrow(AuthorizationException::class);

    // 4. State Admin cannot edit verified visit without audit note, CAN edit with audit note
    expect(fn () => $fieldService->updateVisit($stateAdmin, $verified, ['households_counted' => 325]))
        ->toThrow(ValidationException::class);

    $adminEdited = $fieldService->updateVisit($stateAdmin, $verified, ['households_counted' => 325], 'Corrected after census reconciliation');
    expect($adminEdited->households_counted)->toBe(325);
});
