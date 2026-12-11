<?php

use App\Enums\ReportStatus;
use App\Enums\VisitStatus;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\PublicReport;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\GisService;
use App\Services\TenantContext;
use Database\Seeders\StateSeeder;

beforeEach(function (): void {
    $this->seed(StateSeeder::class);
    app(TenantContext::class)->clear();
});

it('derives placeholder FRD levels accurately in GisService::getFrdForCommunity', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $tenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    $lga = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $collector = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $kogi->id]);
    $gis = app(GisService::class);

    // 1. No report & no visit -> unassessed grey
    $c1 = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'name' => 'Unassessed Village', 'slug' => 'unassessed-village',
    ]);
    expect($gis->getFrdForCommunity($c1))
        ->toMatchArray(['level' => 'unassessed', 'ring' => 'none']);

    // 2. Pending report only -> unverified dashed
    $c2 = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'name' => 'Pending Village', 'slug' => 'pending-village',
    ]);
    PublicReport::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $c2->id, 'status' => ReportStatus::Pending,
    ]);
    expect($gis->getFrdForCommunity($c2))
        ->toMatchArray(['level' => 'unverified', 'ring' => 'dashed']);

    // 3. Verified report only -> high amber
    $c3 = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'name' => 'High Village', 'slug' => 'high-village',
    ]);
    PublicReport::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $c3->id, 'status' => ReportStatus::Verified,
    ]);
    expect($gis->getFrdForCommunity($c3))
        ->toMatchArray(['level' => 'high', 'color' => '#F5A623', 'ring' => 'verified']);

    // 4. Verified field visit + facility + households > 200 -> critical red
    $c4 = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'name' => 'Critical Village', 'slug' => 'critical-village',
    ]);
    FieldVisit::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $c4->id, 'collector_id' => $collector->id,
        'visit_status' => VisitStatus::Verified, 'households_counted' => 350, 'has_school_verified' => true,
    ]);
    expect($gis->getFrdForCommunity($c4))
        ->toMatchArray(['level' => 'critical', 'color' => '#E63946', 'ring' => 'verified']);

    // 5. Verified field visit + households <= 200 -> moderate yellow
    $c5 = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'name' => 'Moderate Village', 'slug' => 'moderate-village',
    ]);
    FieldVisit::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $c5->id, 'collector_id' => $collector->id,
        'visit_status' => VisitStatus::Verified, 'households_counted' => 150, 'has_school_verified' => true,
    ]);
    expect($gis->getFrdForCommunity($c5))
        ->toMatchArray(['level' => 'moderate', 'color' => '#FFC93C', 'ring' => 'verified']);
});
