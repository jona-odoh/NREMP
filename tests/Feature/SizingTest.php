<?php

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
use Database\Seeders\StateSeeder;

beforeEach(function (): void {
    $this->seed(StateSeeder::class);
    app(TenantContext::class)->clear();
});

it('sizes system kW, battery kWh, 550W panels, and beneficiaries accurately', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $tenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    $lga = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $community = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'name' => 'Sizing Village', 'slug' => 'sizing-village',
    ]);
    $user = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $kogi->id]);

    $assessment = Assessment::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $community->id, 'assessor_id' => $user->id,
        'households' => 200,
        'total_demand_kw' => 80.0,
        'daily_energy_kwh' => 320.0,
    ]);

    $eval = app(RecommendationService::class)->evaluate($assessment);

    expect($eval['system_size_kw'])->toBe(100.0)
        ->and($eval['battery_kwh'])->toBe(480.0)
        ->and($eval['panel_count'])->toBe(182)
        ->and($eval['beneficiaries'])->toBe(1100);
});
