<?php

use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\MapCache;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\GeoBoundaryService;
use App\Services\TenantContext;
use App\Services\VerificationService;
use Database\Seeders\GeoBoundarySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    Queue::fake();
    $this->seed([StateSeeder::class, RoleSeeder::class, GeoBoundarySeeder::class]);
    app(TenantContext::class)->clear();
});

it('caches state boundaries in map_cache and invalidates cache when a field visit is verified', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $tenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    RoleSeeder::seedRolesForTenant($tenant->id);

    $lga = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $community = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'name' => 'Cache Test Village', 'slug' => 'cache-test-village',
    ]);

    $boundaryService = app(GeoBoundaryService::class);
    $geojson = $boundaryService->getStateBoundaries();

    expect($geojson['type'])->toBe('FeatureCollection')
        ->and(count($geojson['features']))->toBe(37)
        ->and(MapCache::query()->where('cache_key', 'boundaries:states:all')->exists())->toBeTrue();

    $admin = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $kogi->id]);
    setPermissionsTeamId($tenant->id);
    $admin->assignRole(UserRole::StateAdmin->value);

    $visit = FieldVisit::factory()->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id,
        'ward_id' => $ward->id, 'community_id' => $community->id, 'collector_id' => $admin->id,
        'visit_status' => VisitStatus::Submitted,
    ]);

    app(VerificationService::class)->verifyVisit($admin, $visit, 'Verified to trigger map cache invalidation.');

    expect(MapCache::query()->where('cache_key', 'boundaries:states:all')->exists())->toBeFalse();
});
