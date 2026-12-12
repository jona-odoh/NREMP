<?php

use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\CostEstimate;
use App\Models\CostTemplate;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\PublicReport;
use App\Models\Recommendation;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Services\DashboardService;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

test('federal, state, lga, collector dashboards return strictly scoped KPIs and stakeholder viewer is read-only', function () {
    $kogi = State::factory()->create(['code' => 'KG', 'name' => 'Kogi']);
    $niger = State::factory()->create(['code' => 'NG', 'name' => 'Niger']);

    $kogiTenant = Tenant::factory()->create(['state_id' => $kogi->id, 'slug' => 'kogi']);
    $nigerTenant = Tenant::factory()->create(['state_id' => $niger->id, 'slug' => 'niger']);

    $this->seed(RoleSeeder::class);
    RoleSeeder::seedRolesForTenant($kogiTenant->id);
    RoleSeeder::seedRolesForTenant($nigerTenant->id);

    $federal = User::factory()->create(['tenant_id' => null, 'state_id' => null]);
    setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);
    $federal->assignRole(UserRole::SuperAdmin->value);

    $collector1 = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    setPermissionsTeamId($kogiTenant->id);
    $collector1->assignRole(UserRole::FieldCollector->value);

    $collector2 = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    $collector2->assignRole(UserRole::FieldCollector->value);

    $viewer = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    $viewer->assignRole(UserRole::StakeholderViewer->value);

    $lgaKogi = Lga::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Okene']);
    $wardKogi = Ward::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $lgaKogi->id]);
    $commKogi = Community::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $lgaKogi->id, 'ward_id' => $wardKogi->id]);

    $lgaNiger = Lga::factory()->create(['tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'name' => 'Minna']);
    $wardNiger = Ward::factory()->create(['tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'lga_id' => $lgaNiger->id]);
    $commNiger = Community::factory()->create(['tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'lga_id' => $lgaNiger->id, 'ward_id' => $wardNiger->id]);

    $template = CostTemplate::factory()->create(['tenant_id' => null, 'state_id' => null]);

    // Kogi data
    $reportKogi = PublicReport::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $lgaKogi->id, 'ward_id' => $wardKogi->id,
        'community_id' => $commKogi->id, 'status' => 'pending',
    ]);
    FieldVisit::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $lgaKogi->id, 'ward_id' => $wardKogi->id,
        'community_id' => $commKogi->id, 'collector_id' => $collector1->id, 'visit_status' => 'verified',
    ]);
    FieldVisit::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $lgaKogi->id, 'ward_id' => $wardKogi->id,
        'community_id' => $commKogi->id, 'collector_id' => $collector2->id, 'visit_status' => 'submitted',
    ]);
    $assessKogi = Assessment::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $lgaKogi->id, 'ward_id' => $wardKogi->id,
        'community_id' => $commKogi->id, 'assessor_id' => $federal->id, 'total_demand_kw' => 50.0, 'frd_score' => 80.0,
    ]);
    $recKogi = Recommendation::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $lgaKogi->id, 'ward_id' => $wardKogi->id,
        'community_id' => $commKogi->id, 'assessment_id' => $assessKogi->id, 'recommender_id' => $federal->id,
    ]);
    CostEstimate::factory()->create([
        'tenant_id' => $kogiTenant->id, 'recommendation_id' => $recKogi->id, 'cost_template_id' => $template->id, 'grand_total' => 30_000_000,
    ]);

    // Niger data
    $assessNiger = Assessment::factory()->create([
        'tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'lga_id' => $lgaNiger->id, 'ward_id' => $wardNiger->id,
        'community_id' => $commNiger->id, 'assessor_id' => $federal->id, 'total_demand_kw' => 70.0, 'frd_score' => 60.0,
    ]);
    $recNiger = Recommendation::factory()->create([
        'tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'lga_id' => $lgaNiger->id, 'ward_id' => $wardNiger->id,
        'community_id' => $commNiger->id, 'assessment_id' => $assessNiger->id, 'recommender_id' => $federal->id,
    ]);
    CostEstimate::factory()->create([
        'tenant_id' => $nigerTenant->id, 'recommendation_id' => $recNiger->id, 'cost_template_id' => $template->id, 'grand_total' => 45_000_000,
    ]);

    $service = app(DashboardService::class);

    // 1. Federal KPIs aggregate both states
    $fed = $service->getFederalDashboard('all', true);
    expect($fed['kpis']['total_communities'])->toBe(2)
        ->and($fed['kpis']['communities_assessed'])->toBe(2)
        ->and($fed['kpis']['total_demand_kw'])->toBe(120.0)
        ->and($fed['kpis']['total_capex'])->toBe(75_000_000.0);

    // 2. State Dashboard scoped strictly to Kogi (excludes Niger)
    $kogiDash = $service->getStateDashboard($kogi->id, 'all', true);
    expect($kogiDash['kpis']['communities'])->toBe(1)
        ->and($kogiDash['kpis']['total_demand_kw'])->toBe(50.0)
        ->and($kogiDash['kpis']['total_capex'])->toBe(30_000_000.0);

    // 3. LGA Dashboard scoped strictly to Okene
    $lgaDash = $service->getLgaDashboard($lgaKogi->id, 'all', true);
    expect($lgaDash['kpis']['communities'])->toBe(1)
        ->and($lgaDash['kpis']['pending_reports'])->toBe(1);

    // 4. Collector Dashboard shows ONLY collector1's own visits (1, not 2)
    $colDash = $service->getCollectorDashboard($collector1->id);
    expect($colDash['kpis']['my_visits'])->toBe(1)
        ->and($colDash['kpis']['verified'])->toBe(1);

    // 5. Stakeholder Viewer is read-only (cannot verify report or approve recommendation)
    expect(Gate::forUser($viewer)->allows('verify', $reportKogi))->toBeFalse()
        ->and(Gate::forUser($viewer)->allows('approve', $recKogi))->toBeFalse();
});
