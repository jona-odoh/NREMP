<?php

use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('time filter This Month vs All Time returns distinct field visit counts when data spans months', function () {
    $state = State::factory()->create(['code' => 'KG']);
    $tenant = Tenant::factory()->create(['state_id' => $state->id, 'slug' => 'kogi']);
    $collector = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
    $lga = Lga::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
    $ward = Ward::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id, 'lga_id' => $lga->id]);
    $comm = Community::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id]);

    // 1 visit created today (this month)
    FieldVisit::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $state->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $comm->id, 'collector_id' => $collector->id, 'created_at' => now(),
    ]);

    // 1 visit created 3 months ago
    FieldVisit::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $state->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $comm->id, 'collector_id' => $collector->id, 'created_at' => now()->subMonths(3),
    ]);

    $service = app(DashboardService::class);
    $monthData = $service->getFederalDashboard('month', true);
    $allData = $service->getFederalDashboard('all', true);

    expect($monthData['kpis']['reports_received'])->toBe(1)
        ->and($allData['kpis']['reports_received'])->toBe(2);
});
