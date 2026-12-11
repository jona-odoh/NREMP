<?php

use App\Enums\ElectricitySource;
use App\Enums\OutageFrequency;
use App\Enums\PriorityNeed;
use App\Enums\ReporterType;
use App\Enums\ReportStatus;
use App\Jobs\DispatchPublicReportConfirmation;
use App\Livewire\Public\ReportForm;
use App\Models\Community;
use App\Models\Lga;
use App\Models\PublicReport;
use App\Models\State;
use App\Models\Tenant;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Database\Seeders\StateSeeder;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(StateSeeder::class);
    app(TenantContext::class)->clear();
});

it('allows a guest to submit a public report with NG tracking code and stamped tenant and state', function (): void {
    Queue::fake();

    $kogiState = State::query()->where('code', 'KG')->firstOrFail();
    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogiState->id]);
    $kogiState->update(['tenant_id' => $kogiTenant->id]);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
        'name' => 'Okene',
        'slug' => 'okene',
    ]);
    $bariki = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
        'lga_id' => $okene->id,
        'name' => 'Bariki',
        'slug' => 'bariki',
    ]);
    $community = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
        'lga_id' => $okene->id,
        'ward_id' => $bariki->id,
        'name' => 'Abuga Village',
        'slug' => 'abuga-village',
    ]);

    Livewire::test(ReportForm::class)
        ->set('state_id', $kogiState->id)
        ->set('lga_id', $okene->id)
        ->set('ward_id', $bariki->id)
        ->set('community_id', $community->id)
        ->call('nextStep')
        ->assertSet('step', 2)
        ->set('has_electricity', false)
        ->set('electricity_source', ElectricitySource::None->value)
        ->set('hours_per_day', 0)
        ->set('outage_frequency', OutageFrequency::Daily->value)
        ->set('priority_need', PriorityNeed::HealthCentre->value)
        ->set('main_challenge', 'Our primary health centre has had no grid power for 18 months.')
        ->call('nextStep')
        ->assertSet('step', 3)
        ->set('households_affected', 420)
        ->set('has_health_centre', true)
        ->set('reporter_name', 'Ibrahim Musa')
        ->set('reporter_phone', '+2348031112222')
        ->set('reporter_type', ReporterType::CommunityLeader->value)
        ->set('consent', true)
        ->call('submit')
        ->assertHasNoErrors();

    $report = PublicReport::withoutGlobalScope(TenantScope::class)->firstOrFail();
    $year = date('Y');

    expect($report->tracking_code)->toMatch("/^NG-KG-{$year}-\\d{6}$/")
        ->and($report->tenant_id)->toBe($kogiTenant->id)
        ->and($report->state_id)->toBe($kogiState->id)
        ->and($report->status)->toBe(ReportStatus::Pending);

    Queue::assertPushed(DispatchPublicReportConfirmation::class);
});
