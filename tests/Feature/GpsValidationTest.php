<?php

use App\Actions\CreatePublicReport;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Database\Seeders\StateSeeder;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    Queue::fake();
    $this->seed(StateSeeder::class);
    app(TenantContext::class)->clear();
});

it('ignores GPS coordinates outside Nigeria bounds and accepts valid coordinates inside Nigeria', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'name' => 'Okene',
        'slug' => 'okene',
    ]);

    $action = app(CreatePublicReport::class);

    // Outside Nigeria (London) -> ignored, report still created
    $outside = $action->execute([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'lga_id' => $okene->id,
        'community_name' => 'Manual Selection Village',
        'reporter_name' => 'Grace Ojo',
        'main_challenge' => 'No electricity in the community.',
        'latitude' => 51.5074,
        'longitude' => -0.1278,
        'location_accuracy_m' => 25,
    ]);

    expect($outside['report']->latitude)->toBeNull()
        ->and($outside['report']->longitude)->toBeNull()
        ->and($outside['report']->location_accuracy_m)->toBeNull();

    // Inside Nigeria (Kogi) -> accepted
    $inside = $action->execute([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'lga_id' => $okene->id,
        'community_name' => 'Abuga Village',
        'reporter_name' => 'Musa Danjuma',
        'main_challenge' => 'Frequent blackouts affecting water pump.',
        'latitude' => 7.5521,
        'longitude' => 6.2358,
        'location_accuracy_m' => 18,
    ]);

    expect((float) $inside['report']->latitude)->toBe(7.5521)
        ->and((float) $inside['report']->longitude)->toBe(6.2358)
        ->and($inside['report']->location_accuracy_m)->toBe(18);
});
