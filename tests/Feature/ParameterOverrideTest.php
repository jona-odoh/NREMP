<?php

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

it('uses federal default 0.10 loss when no state params exist and applies state 0.12 override when set', function (): void {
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
        'name' => 'Override Test Village', 'slug' => 'override-test-village',
    ]);

    $admin = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $kogi->id]);
    setPermissionsTeamId($tenant->id);
    $admin->assignRole(UserRole::StateAdmin->value);

    $service = app(AssessmentService::class);
    $appliances = [['name' => 'LED Bulb', 'wattage' => 100, 'quantity_per_household' => 1, 'hours_per_day' => 5]];

    // 1. Federal default (10% loss)
    $defaultAssessment = $service->createAssessment($admin, [
        'community_id' => $community->id,
        'households' => 100,
        'settlement_density' => 'dense',
        'appliances' => $appliances,
    ]);

    expect((float) $defaultAssessment->distribution_loss_margin_used)->toBe(0.10)
        ->and((float) $defaultAssessment->total_demand_kw)->toBe(8.25);

    // 2. State override (12% loss)
    $service->updateParameters($admin, $tenant->id, $kogi->id, [
        'distribution_loss_margin' => 0.12,
        'coincidence_factor_dense' => 0.75,
        'coincidence_factor_dispersed' => 0.60,
        'coincidence_factor_clustered' => 0.70,
        'coincidence_factor_default' => 0.70,
    ], 'Kogi rural feeder line loss adjustment.');

    $overridden = $service->createAssessment($admin, [
        'community_id' => $community->id,
        'households' => 100,
        'settlement_density' => 'dense',
        'appliances' => $appliances,
    ]);

    expect((float) $overridden->distribution_loss_margin_used)->toBe(0.12)
        ->and((float) $overridden->total_demand_kw)->toBe(8.4);
});
