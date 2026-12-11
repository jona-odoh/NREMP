<?php

use App\Enums\AssessmentStatus;
use App\Enums\UserRole;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\AssessmentService;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;

beforeEach(function (): void {
    $this->seed([StateSeeder::class, RoleSeeder::class]);
    app(TenantContext::class)->clear();
});

it('preserves old parameters_snapshot after parameter changes and recalculates into a new assessment', function (): void {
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
        'name' => 'Snapshot Village', 'slug' => 'snapshot-village',
    ]);

    $admin = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $kogi->id]);
    setPermissionsTeamId($tenant->id);
    $admin->assignRole(UserRole::StateAdmin->value);

    $service = app(AssessmentService::class);
    $old = $service->createAssessment($admin, [
        'community_id' => $community->id,
        'households' => 100,
        'settlement_density' => 'dense',
        'appliances' => [['name' => 'Fan', 'wattage' => 100, 'quantity_per_household' => 1, 'hours_per_day' => 5]],
    ]);

    // Update parameters to 15% loss
    $service->updateParameters($admin, $tenant->id, $kogi->id, [
        'distribution_loss_margin' => 0.15,
        'coincidence_factor_dense' => 0.75,
        'coincidence_factor_dispersed' => 0.60,
        'coincidence_factor_clustered' => 0.70,
        'coincidence_factor_default' => 0.70,
    ], 'Updated distribution loss assumption');

    // Old assessment snapshot MUST remain unchanged (0.10)
    expect((float) $old->fresh()->distribution_loss_margin_used)->toBe(0.10)
        ->and((float) $old->fresh()->parameters_snapshot['parameters']['distribution_loss_margin'])->toBe(0.10);

    // Recalculate creates new assessment with 0.15 and supersedes old
    $recalculated = $service->recalculateAssessment($admin, $old);

    expect($recalculated->id)->not->toBe($old->id)
        ->and((float) $recalculated->distribution_loss_margin_used)->toBe(0.15)
        ->and($old->fresh()->status)->toBe(AssessmentStatus::Superseded)
        ->and($old->fresh()->superseded_by)->toBe($recalculated->id);
});
