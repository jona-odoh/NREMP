<?php

use App\Enums\CostComponent;
use App\Enums\CostUnit;
use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\CostingService;
use App\Services\RecommendationService;
use App\Services\TenantContext;
use Database\Seeders\CostTemplateSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;

beforeEach(function (): void {
    $this->seed([StateSeeder::class, RoleSeeder::class, CostTemplateSeeder::class]);
    app(TenantContext::class)->clear();
});

it('keeps old cost estimate snapshot unchanged after cost template prices update, while regenerate uses new prices', function (): void {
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
        'name' => 'Cost Snapshot Village', 'slug' => 'cost-snapshot-village',
    ]);
    $admin = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $kogi->id]);
    setPermissionsTeamId($tenant->id);
    $admin->assignRole(UserRole::StateAdmin->value);

    $assessment = Assessment::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'assessor_id' => $admin->id,
        'households' => 150, 'total_demand_kw' => 60.0, 'daily_energy_kwh' => 240.0,
    ]);

    $recService = app(RecommendationService::class);
    $costService = app(CostingService::class);

    $first = $recService->generate($admin, $assessment);
    $oldGrandTotal = (float) $first['cost_estimate']->grand_total;
    $oldLineItems = $first['cost_estimate']->line_items;

    // Update Kogi cost template with higher 2027 prices
    $costService->updateTemplateVersion(
        $admin,
        $tenant->id,
        $kogi->id,
        ['name' => 'Kogi 2027 Updated', 'price_year' => 2027, 'inflation_index' => 1.250],
        [
            ['component' => CostComponent::SolarPanels->value, 'unit' => CostUnit::PerKw->value, 'unit_price' => 900000.0],
        ],
        '2027 FX revision',
    );

    // Old estimate snapshot MUST NOT change
    expect((float) $first['cost_estimate']->fresh()->grand_total)->toBe($oldGrandTotal)
        ->and($first['cost_estimate']->fresh()->line_items)->toBe($oldLineItems)
        ->and($first['cost_estimate']->fresh()->price_year_used)->toBe(2026);

    // Regenerate picks up new 2027 template
    $second = $recService->generate($admin, $assessment);

    expect($second['cost_estimate']->price_year_used)->toBe(2027)
        ->and((float) $second['cost_estimate']->inflation_index_used)->toBe(1.25)
        ->and((float) $second['cost_estimate']->grand_total)->not->toBe($oldGrandTotal);
});
