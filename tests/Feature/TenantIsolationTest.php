<?php

use App\Models\Assessment;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\PrioritisationRun;
use App\Models\PublicReport;
use App\Models\Recommendation;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Database\Seeders\StateSeeder;

beforeEach(function (): void {
    $this->seed(StateSeeder::class);
    app(TenantContext::class)->clear();
});

it('isolates Kogi public reports so they are not visible when browsing Niger tenant', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $niger = State::query()->where('code', 'NG')->firstOrFail();

    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    $nigerTenant = Tenant::factory()->create(['slug' => 'niger', 'state_id' => $niger->id]);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'name' => 'Okene',
        'slug' => 'okene',
    ]);

    $kogiReport = PublicReport::factory()->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'lga_id' => $okene->id,
        'ward_id' => null,
        'community_id' => null,
        'community_name' => 'Kogi Hidden Village',
        'tracking_code' => 'NG-KG-2026-000777',
    ]);

    // Visible on Kogi tenant portal
    $this->get('/kogi/track/NG-KG-2026-000777')
        ->assertOk()
        ->assertSee('Kogi Hidden Village');

    // Not visible on Niger tenant portal
    $this->get('/niger/track/NG-KG-2026-000777')
        ->assertOk()
        ->assertSee('Report Not Found')
        ->assertDontSee('Kogi Hidden Village');

    // Direct query under Niger TenantContext cannot see Kogi report
    app(TenantContext::class)->set($nigerTenant);
    expect(PublicReport::query()->find($kogiReport->id))->toBeNull();
});

it('isolates Kogi field visits so they are not visible in Niger tenant', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $niger = State::query()->where('code', 'NG')->firstOrFail();

    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    $nigerTenant = Tenant::factory()->create(['slug' => 'niger', 'state_id' => $niger->id]);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'name' => 'Okene',
        'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'lga_id' => $okene->id,
        'name' => 'Bariki',
        'slug' => 'bariki',
    ]);
    $community = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'lga_id' => $okene->id,
        'ward_id' => $ward->id,
        'name' => 'Abuga Village',
        'slug' => 'abuga-village',
    ]);
    $collector = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);

    $kogiVisit = FieldVisit::factory()->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'lga_id' => $okene->id,
        'ward_id' => $ward->id,
        'community_id' => $community->id,
        'collector_id' => $collector->id,
    ]);

    app(TenantContext::class)->set($nigerTenant);
    expect(FieldVisit::query()->find($kogiVisit->id))->toBeNull();

    app(TenantContext::class)->set($kogiTenant);
    expect(FieldVisit::query()->find($kogiVisit->id)?->id)->toBe($kogiVisit->id);
});

it('isolates Kogi energy assessments so they are not visible in Niger tenant', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $niger = State::query()->where('code', 'NG')->firstOrFail();

    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    $nigerTenant = Tenant::factory()->create(['slug' => 'niger', 'state_id' => $niger->id]);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $community = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $ward->id,
        'name' => 'Assessment Village', 'slug' => 'assessment-village',
    ]);
    $assessor = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);

    $assessment = Assessment::factory()->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'lga_id' => $okene->id,
        'ward_id' => $ward->id,
        'community_id' => $community->id,
        'assessor_id' => $assessor->id,
    ]);

    app(TenantContext::class)->set($nigerTenant);
    expect(Assessment::query()->find($assessment->id))->toBeNull();

    app(TenantContext::class)->set($kogiTenant);
    expect(Assessment::query()->find($assessment->id)?->id)->toBe($assessment->id);
});

it('isolates Kogi recommendations so they are not visible in Niger tenant', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $niger = State::query()->where('code', 'NG')->firstOrFail();

    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    $nigerTenant = Tenant::factory()->create(['slug' => 'niger', 'state_id' => $niger->id]);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $community = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $ward->id,
        'name' => 'Rec Isolation Village', 'slug' => 'rec-isolation-village',
    ]);
    $user = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    $assessment = Assessment::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id,
        'ward_id' => $ward->id, 'community_id' => $community->id, 'assessor_id' => $user->id,
    ]);
    $rec = Recommendation::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id,
        'ward_id' => $ward->id, 'community_id' => $community->id, 'assessment_id' => $assessment->id,
        'recommender_id' => $user->id,
    ]);

    app(TenantContext::class)->set($nigerTenant);
    expect(Recommendation::query()->find($rec->id))->toBeNull();

    app(TenantContext::class)->set($kogiTenant);
    expect(Recommendation::query()->find($rec->id)?->id)->toBe($rec->id);
});

it('isolates Kogi prioritisation runs from Niger tenant and keeps national runs Federal-only', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $niger = State::query()->where('code', 'NG')->firstOrFail();

    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    $nigerTenant = Tenant::factory()->create(['slug' => 'niger', 'state_id' => $niger->id]);
    $user = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);

    $kogiRun = PrioritisationRun::factory()->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'scope' => 'state',
        'created_by' => $user->id,
    ]);

    $nationalRun = PrioritisationRun::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => null,
        'scope' => 'national',
        'state_id' => null,
        'lga_id' => null,
        'name' => 'National Priority Run',
        'weights_snapshot' => ['need' => 30, 'population' => 25, 'institutions' => 20, 'cost_effectiveness' => 15, 'feasibility' => 10],
        'equity_modifier_enabled' => false,
        'equity_boost_value' => 0,
        'total_communities_ranked' => 0,
        'total_capex' => 0,
        'created_by' => $user->id,
        'status' => 'published',
    ]);

    app(TenantContext::class)->set($nigerTenant);
    expect(PrioritisationRun::query()->find($kogiRun->id))->toBeNull()
        ->and(PrioritisationRun::query()->find($nationalRun->id))->toBeNull();

    app(TenantContext::class)->set($kogiTenant);
    expect(PrioritisationRun::query()->find($kogiRun->id)?->id)->toBe($kogiRun->id)
        ->and(PrioritisationRun::query()->find($nationalRun->id))->toBeNull();
});
