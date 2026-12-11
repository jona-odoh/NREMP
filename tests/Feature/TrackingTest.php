<?php

use App\Actions\FindReportByTrackingCode;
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

it('finds reports by new NG code (case-insensitive, with or without dashes), supports legacy KOGI codes, and renders friendly not-found', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'name' => 'Okene',
        'slug' => 'okene',
    ]);

    $newReport = PublicReport::factory()->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'lga_id' => $okene->id,
        'ward_id' => null,
        'community_id' => null,
        'community_name' => 'Bariki Settlement',
        'tracking_code' => 'NG-KG-2026-000123',
    ]);

    $legacyReport = PublicReport::factory()->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'lga_id' => $okene->id,
        'ward_id' => null,
        'community_id' => null,
        'community_name' => 'Idah Legacy Village',
        'tracking_code' => 'KOGI-2025-00456',
    ]);

    $finder = app(FindReportByTrackingCode::class);

    expect($finder->execute('ng-kg-2026-000123')?->id)->toBe($newReport->id)
        ->and($finder->execute('NGKG2026000123')?->id)->toBe($newReport->id)
        ->and($finder->execute('  ng kg 2026 000123  ')?->id)->toBe($newReport->id)
        ->and($finder->execute('kogi-2025-00456')?->id)->toBe($legacyReport->id)
        ->and($finder->execute('KOGI202500456')?->id)->toBe($legacyReport->id);

    $this->get('/track/NG-KG-2026-000123')
        ->assertOk()
        ->assertSee('NG-KG-2026-000123')
        ->assertSee('Bariki Settlement');

    $this->get('/track/NG-KG-2026-999999')
        ->assertOk()
        ->assertSee('Report Not Found');
});
