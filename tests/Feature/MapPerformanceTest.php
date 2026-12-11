<?php

use App\Enums\UserRole;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\GisService;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed([StateSeeder::class, RoleSeeder::class]);
    app(TenantContext::class)->clear();
});

it('caps viewport query at 500 communities and avoids N+1 queries across 5000 seeded communities', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $tenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    RoleSeeder::seedRolesForTenant($tenant->id);

    $lga = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);

    // Bulk insert 5,000 communities in Kogi bounding box
    $now = now()->toDateTimeString();
    $rows = [];
    for ($i = 1; $i <= 5000; $i++) {
        $rows[] = [
            'tenant_id' => $tenant->id,
            'state_id' => $kogi->id,
            'lga_id' => $lga->id,
            'ward_id' => $ward->id,
            'name' => "Perf Community {$i}",
            'slug' => "perf-community-{$i}",
            'latitude' => 7.20 + (($i % 100) * 0.005),
            'longitude' => 6.10 + ((intdiv($i, 100) % 50) * 0.01),
            'settlement_type' => 'clustered',
            'estimated_households' => 100 + ($i % 300),
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if (count($rows) === 500) {
            DB::table('communities')->insert($rows);
            $rows = [];
        }
    }

    $admin = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $kogi->id]);
    setPermissionsTeamId($tenant->id);
    $admin->assignRole(UserRole::StateAdmin->value);
    app(TenantContext::class)->set($tenant);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $result = app(GisService::class)->getCommunitiesInBounds(8.0, 7.0, 7.0, 6.0, [], $admin);

    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect(count($result['communities']))->toBeLessThanOrEqual(500)
        ->and($result['total_in_bounds'])->toBe(5000)
        ->and($queryCount)->toBeLessThan(10);
});
