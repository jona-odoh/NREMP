<?php

use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Database\Seeders\StateSeeder;
use Illuminate\Support\Facades\Cache;

beforeEach(function (): void {
    Cache::flush();
    $this->seed(StateSeeder::class);
    app(TenantContext::class)->clear();
});

it('filters LGAs by state, wards by LGA, and communities by ward with tenant scoping', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $niger = State::query()->where('code', 'NG')->firstOrFail();

    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id, 'domain' => 'kogi.remp.com.ng']);
    $nigerTenant = Tenant::factory()->create(['slug' => 'niger', 'state_id' => $niger->id, 'domain' => 'niger.remp.com.ng']);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'name' => 'Okene',
        'slug' => 'okene',
    ]);
    $bida = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $nigerTenant->id,
        'state_id' => $niger->id,
        'name' => 'Bida',
        'slug' => 'bida',
    ]);

    $bariki = Ward::withoutGlobalScope(TenantScope::class)->create([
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
        'ward_id' => $bariki->id,
        'name' => 'Abuga Village',
        'slug' => 'abuga-village',
    ]);

    // Subdomain tenant-scoped states returns only Kogi
    $this->getJson('http://kogi.remp.com.ng/api/geography/states')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', 'KG');

    // LGAs filtered by Kogi state
    $this->getJson("http://kogi.remp.com.ng/api/geography/lgas?state_id={$kogi->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Okene');

    // Niger LGAs not leaked when requesting via Kogi tenant subdomain
    $this->getJson("http://kogi.remp.com.ng/api/geography/lgas?state_id={$niger->id}")
        ->assertOk()
        ->assertJsonCount(0, 'data');

    // Wards filtered by Okene LGA
    $this->getJson("http://kogi.remp.com.ng/api/geography/wards?lga_id={$okene->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $bariki->id);

    // Communities filtered by Bariki Ward
    $this->getJson("http://kogi.remp.com.ng/api/geography/communities?ward_id={$bariki->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $community->id);

    // Confirm Bida exists on Niger subdomain
    $this->getJson("http://niger.remp.com.ng/api/geography/lgas?state_id={$niger->id}")
        ->assertOk()
        ->assertJsonPath('data.0.id', $bida->id);
});
