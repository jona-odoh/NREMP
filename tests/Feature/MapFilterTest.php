<?php

use App\Enums\AssessmentStatus;
use App\Enums\FrdLevel;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\PublicReport;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed([StateSeeder::class, RoleSeeder::class]);
    app(TenantContext::class)->clear();
});

it('filters map communities by FRD, status, search name, and combined criteria', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    RoleSeeder::seedRolesForTenant($kogiTenant->id);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);

    $criticalComm = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $ward->id,
        'name' => 'Alpha Critical Town', 'slug' => 'alpha-critical', 'latitude' => 7.55, 'longitude' => 6.23, 'estimated_households' => 450,
    ]);
    $pendingComm = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $ward->id,
        'name' => 'Beta Pending Village', 'slug' => 'beta-pending', 'latitude' => 7.56, 'longitude' => 6.24, 'estimated_households' => 120,
    ]);

    $admin = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    setPermissionsTeamId($kogiTenant->id);
    $admin->assignRole(UserRole::StateAdmin->value);

    FieldVisit::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $ward->id,
        'community_id' => $criticalComm->id, 'collector_id' => $admin->id,
        'visit_status' => VisitStatus::Verified, 'households_counted' => 450, 'has_health_centre_verified' => true,
    ]);

    Assessment::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $ward->id,
        'community_id' => $criticalComm->id, 'assessor_id' => $admin->id,
        'status' => AssessmentStatus::Calculated, 'frd_level' => FrdLevel::Critical, 'frd_score' => 82.0,
    ]);

    PublicReport::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $ward->id,
        'community_id' => $pendingComm->id, 'status' => ReportStatus::Pending,
    ]);

    Sanctum::actingAs($admin);

    // Filter by FRD = critical
    $this->getJson('/api/v1/map/communities?north=8.0&south=7.0&east=7.0&west=6.0&frd=critical')
        ->assertOk()
        ->assertJsonCount(1, 'communities')
        ->assertJsonPath('communities.0.id', $criticalComm->id);

    // Filter by status = pending
    $this->getJson('/api/v1/map/communities?north=8.0&south=7.0&east=7.0&west=6.0&status=pending')
        ->assertOk()
        ->assertJsonCount(1, 'communities')
        ->assertJsonPath('communities.0.id', $pendingComm->id);

    // Search by name + status combined
    $this->getJson('/api/v1/map/communities?north=8.0&south=7.0&east=7.0&west=6.0&search=Alpha&frd=critical')
        ->assertOk()
        ->assertJsonCount(1, 'communities')
        ->assertJsonPath('communities.0.name', 'Alpha Critical Town');
});
