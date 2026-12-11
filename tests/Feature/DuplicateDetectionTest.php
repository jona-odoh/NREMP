<?php

use App\Actions\CreatePublicReport;
use App\Enums\ReportStatus;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Database\Seeders\StateSeeder;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    Queue::fake();
    $this->seed(StateSeeder::class);
    app(TenantContext::class)->clear();
});

it('marks duplicate reports within 24h per tenant and community, allows after 24h, and isolates across tenants', function (): void {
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

    $action = app(CreatePublicReport::class);

    // 1. Original submission
    $first = $action->execute([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'lga_id' => $okene->id,
        'ward_id' => $ward->id,
        'community_id' => $community->id,
        'reporter_name' => 'Amina Sani',
        'reporter_phone' => '+2348039990001',
        'main_challenge' => 'No power supply for community clinic and borehole.',
    ]);

    expect($first['is_duplicate'])->toBeFalse()
        ->and($first['report']->status)->toBe(ReportStatus::Pending);

    // 2. Duplicate within 24h (same community + same phone)
    $second = $action->execute([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'lga_id' => $okene->id,
        'ward_id' => $ward->id,
        'community_id' => $community->id,
        'reporter_name' => 'Amina Sani',
        'reporter_phone' => '+2348039990001',
        'main_challenge' => 'Still waiting for power.',
    ]);

    expect($second['is_duplicate'])->toBeTrue()
        ->and($second['report']->status)->toBe(ReportStatus::Duplicate)
        ->and($second['report']->duplicate_of_id)->toBe($first['report']->id)
        ->and($second['message'])->toContain($first['report']->tracking_code);

    // 3. Same community_id in a different tenant must NOT be blocked as duplicate
    $crossTenant = $action->execute([
        'tenant_id' => $nigerTenant->id,
        'state_id' => $niger->id,
        'lga_id' => $okene->id,
        'ward_id' => $ward->id,
        'community_id' => $community->id,
        'reporter_name' => 'Amina Sani',
        'reporter_phone' => '+2348039990001',
        'main_challenge' => 'No power supply for community clinic and borehole.',
    ]);

    expect($crossTenant['is_duplicate'])->toBeFalse()
        ->and($crossTenant['report']->status)->toBe(ReportStatus::Pending);

    // 4. After 24h, same community + different phone/name is allowed as pending
    $first['report']->forceFill(['created_at' => now()->subHours(26)])->save();
    $second['report']->forceFill(['created_at' => now()->subHours(25)])->save();

    $after24h = $action->execute([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'lga_id' => $okene->id,
        'ward_id' => $ward->id,
        'community_id' => $community->id,
        'reporter_name' => 'Joseph Ade',
        'reporter_phone' => '+2348051110002',
        'main_challenge' => 'Transformer damaged last month.',
    ]);

    expect($after24h['is_duplicate'])->toBeFalse()
        ->and($after24h['report']->status)->toBe(ReportStatus::Pending);
});
