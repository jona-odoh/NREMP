<?php

use App\Enums\RecommendationStatus;
use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\RecommendationService;
use App\Services\TenantContext;
use Database\Seeders\CostTemplateSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(function (): void {
    $this->seed([StateSeeder::class, RoleSeeder::class, CostTemplateSeeder::class]);
    app(TenantContext::class)->clear();
});

it('blocks Field Collector from generating, blocks LGA Officer from approving, and restricts State Admin approval to own state', function (): void {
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
        'name' => 'Perm Rec Village', 'slug' => 'perm-rec-village',
    ]);

    $collector = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'assigned_lga_ids' => [$okene->id]]);
    $lgaOfficer = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'assigned_lga_ids' => [$okene->id]]);
    $kogiAdmin = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    $nigerAdmin = User::factory()->create(['tenant_id' => $nigerTenant->id, 'state_id' => $niger->id]);

    setPermissionsTeamId($kogiTenant->id);
    $collector->assignRole(UserRole::FieldCollector->value);
    $lgaOfficer->assignRole(UserRole::LgaOfficer->value);
    $kogiAdmin->assignRole(UserRole::StateAdmin->value);

    setPermissionsTeamId($nigerTenant->id);
    $nigerAdmin->assignRole(UserRole::StateAdmin->value);

    $assessment = Assessment::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'assessor_id' => $kogiAdmin->id,
        'households' => 150, 'total_demand_kw' => 60.0, 'daily_energy_kwh' => 240.0,
    ]);

    $service = app(RecommendationService::class);

    // 1. Field Collector cannot generate recommendation
    expect(fn () => $service->generate($collector, $assessment))
        ->toThrow(AuthorizationException::class);

    // Generate as Kogi State Admin
    $result = $service->generate($kogiAdmin, $assessment);
    $rec = $result['recommendation'];

    // 2. LGA Officer cannot approve recommendation/cost
    expect(fn () => $service->approve($lgaOfficer, $rec))
        ->toThrow(AuthorizationException::class);

    // 3. Niger State Admin cannot approve Kogi recommendation
    expect(fn () => $service->approve($nigerAdmin, $rec))
        ->toThrow(AuthorizationException::class);

    // 4. Kogi State Admin CAN approve in own State
    $approved = $service->approve($kogiAdmin, $rec, 'Approved for 2026 capital budget.');
    expect($approved->status)->toBe(RecommendationStatus::Approved)
        ->and($approved->activeCostEstimate->status)->toBe(RecommendationStatus::Approved);
});
