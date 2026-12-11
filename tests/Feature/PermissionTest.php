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
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(function (): void {
    $this->seed([StateSeeder::class, RoleSeeder::class]);
    app(TenantContext::class)->clear();
});

it('enforces assessment and parameter permissions for LGA Officer, Field Collector, and cross-state State Admin', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $niger = State::query()->where('code', 'NG')->firstOrFail();

    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    $nigerTenant = Tenant::factory()->create(['slug' => 'niger', 'state_id' => $niger->id]);
    RoleSeeder::seedRolesForTenant($kogiTenant->id);
    RoleSeeder::seedRolesForTenant($nigerTenant->id);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $community = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $ward->id,
        'name' => 'Perm Village', 'slug' => 'perm-village',
    ]);

    $lgaOfficer = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'assigned_lga_ids' => [$okene->id]]);
    $collector = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'assigned_lga_ids' => [$okene->id]]);
    $kogiAdmin = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);

    setPermissionsTeamId($kogiTenant->id);
    $lgaOfficer->assignRole(UserRole::LgaOfficer->value);
    $collector->assignRole(UserRole::FieldCollector->value);
    $kogiAdmin->assignRole(UserRole::StateAdmin->value);

    $service = app(AssessmentService::class);

    // 1. LGA Officer cannot edit parameters
    expect(fn () => $service->updateParameters($lgaOfficer, $kogiTenant->id, $kogi->id, ['distribution_loss_margin' => 0.12], 'Unauthorized'))
        ->toThrow(AuthorizationException::class);

    // 2. Field Collector cannot create assessment
    expect(fn () => $service->createAssessment($collector, [
        'community_id' => $community->id,
        'households' => 100,
        'appliances' => [['name' => 'LED Bulb', 'wattage' => 10, 'quantity_per_household' => 2, 'hours_per_day' => 5]],
    ]))->toThrow(AuthorizationException::class);

    // 3. Kogi State Admin cannot edit Niger State parameters
    expect(fn () => $service->updateParameters($kogiAdmin, $nigerTenant->id, $niger->id, ['distribution_loss_margin' => 0.14], 'Cross-state attempt'))
        ->toThrow(AuthorizationException::class);
});
