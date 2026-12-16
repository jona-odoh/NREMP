<?php

use App\Enums\AssessmentStatus;
use App\Enums\FrdLevel;
use App\Enums\VisitStatus;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\Lga;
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

it('derives FRD levels in GisService::getFrdForCommunity from real assessments with pending/unassessed fallback', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $tenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    $lga = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $assessor = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $kogi->id]);
    $gis = app(GisService::class);

    // 1. No report & no assessment -> unassessed grey
    $c1 = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'name' => 'Unassessed Village', 'slug' => 'unassessed-village',
    ]);
    expect($gis->getFrdForCommunity($c1))
        ->toMatchArray(['level' => 'unassessed', 'ring' => 'none']);

    // 2. Submitted field visit only -> unverified dashed
    $c2 = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'name' => 'Pending Village', 'slug' => 'pending-village',
    ]);
    FieldVisit::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $c2->id, 'collector_id' => $assessor->id, 'visit_status' => VisitStatus::Submitted,
    ]);
    expect($gis->getFrdForCommunity($c2))
        ->toMatchArray(['level' => 'unverified', 'ring' => 'dashed']);

    // 3. Active calculated assessment with critical FRD -> critical red + verified ring
    $c3 = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'name' => 'Critical Village', 'slug' => 'critical-village',
    ]);
    Assessment::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'community_id' => $c3->id, 'assessor_id' => $assessor->id,
        'status' => AssessmentStatus::Calculated, 'frd_level' => FrdLevel::Critical, 'frd_score' => 84.5,
    ]);
    expect($gis->getFrdForCommunity($c3))
        ->toMatchArray(['level' => 'critical', 'color' => '#E63946', 'ring' => 'verified']);
});
