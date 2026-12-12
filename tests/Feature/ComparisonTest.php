<?php

use App\Exports\StateComparisonExport;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\CostEstimate;
use App\Models\CostTemplate;
use App\Models\Lga;
use App\Models\Recommendation;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('comparison service returns side-by-side metrics for Kogi vs Niger with insight text and export array', function () {
    $kogi = State::factory()->create(['code' => 'KG', 'name' => 'Kogi']);
    $niger = State::factory()->create(['code' => 'NG', 'name' => 'Niger']);
    $kogiTenant = Tenant::factory()->create(['state_id' => $kogi->id, 'slug' => 'kogi']);
    $nigerTenant = Tenant::factory()->create(['state_id' => $niger->id, 'slug' => 'niger']);
    $user = User::factory()->create(['tenant_id' => null, 'state_id' => null]);
    $template = CostTemplate::factory()->create(['tenant_id' => null, 'state_id' => null]);

    foreach ([[$kogiTenant, $kogi, 85.0, 40_000], [$nigerTenant, $niger, 62.0, 95_000]] as [$t, $s, $frd, $costHh]) {
        $lga = Lga::factory()->create(['tenant_id' => $t->id, 'state_id' => $s->id]);
        $ward = Ward::factory()->create(['tenant_id' => $t->id, 'state_id' => $s->id, 'lga_id' => $lga->id]);
        $comm = Community::factory()->create(['tenant_id' => $t->id, 'state_id' => $s->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id]);
        $a = Assessment::factory()->create([
            'tenant_id' => $t->id, 'state_id' => $s->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
            'community_id' => $comm->id, 'assessor_id' => $user->id, 'frd_score' => $frd, 'total_demand_kw' => 40.0,
        ]);
        $r = Recommendation::factory()->create([
            'tenant_id' => $t->id, 'state_id' => $s->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
            'community_id' => $comm->id, 'assessment_id' => $a->id, 'recommender_id' => $user->id,
        ]);
        CostEstimate::factory()->create([
            'tenant_id' => $t->id, 'recommendation_id' => $r->id, 'cost_template_id' => $template->id,
            'grand_total' => $costHh * 100, 'cost_per_household' => $costHh,
        ]);
    }

    $data = app(DashboardService::class)->getComparisonData([$kogi->id, $niger->id]);

    expect($data['rows'])->toHaveCount(2)
        ->and($data['insight'])->toContain('Kogi')
        ->and($data['insight'])->toContain('Niger')
        ->and($data['insight'])->toContain('lower CAPEX per household');

    $export = new StateComparisonExport($data['rows']);
    expect($export->array())->toHaveCount(3);
});
