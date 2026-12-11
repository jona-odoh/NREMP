<?php

use App\Models\Lga;
use App\Models\PublicReport;
use App\Models\State;
use App\Models\Tenant;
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
