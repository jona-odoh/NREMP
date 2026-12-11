<?php

use App\Enums\UserRole;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;

beforeEach(function (): void {
    $this->seed(StateSeeder::class);
    $this->seed(RoleSeeder::class);
    app(TenantContext::class)->clear();
});

it('prevents a user in Kogi tenant from seeing a community in Niger tenant', function (): void {
    $kogiState = State::query()->where('code', 'KG')->firstOrFail();
    $nigerState = State::query()->where('code', 'NG')->firstOrFail();

    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogiState->id]);
    $nigerTenant = Tenant::factory()->create(['slug' => 'niger', 'state_id' => $nigerState->id]);

    $kogiLga = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
        'name' => 'Okene',
        'slug' => 'okene',
    ]);
    $kogiWard = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
        'lga_id' => $kogiLga->id,
        'name' => 'Bariki',
        'slug' => 'bariki',
    ]);
    $kogiCommunity = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
        'lga_id' => $kogiLga->id,
        'ward_id' => $kogiWard->id,
        'name' => 'Bariki Rural',
        'slug' => 'bariki-rural',
    ]);

    $nigerLga = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $nigerTenant->id,
        'state_id' => $nigerState->id,
        'name' => 'Bida',
        'slug' => 'bida',
    ]);
    $nigerWard = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $nigerTenant->id,
        'state_id' => $nigerState->id,
        'lga_id' => $nigerLga->id,
        'name' => 'Bida Central',
        'slug' => 'bida-central',
    ]);
    $nigerCommunity = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $nigerTenant->id,
        'state_id' => $nigerState->id,
        'lga_id' => $nigerLga->id,
        'ward_id' => $nigerWard->id,
        'name' => 'Bida Settlement',
        'slug' => 'bida-settlement',
    ]);

    $kogiUser = User::factory()->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
    ]);

    $this->actingAs($kogiUser);

    $visibleIds = Community::query()->pluck('id')->all();

    expect($visibleIds)
        ->toContain($kogiCommunity->id)
        ->not->toContain($nigerCommunity->id);

    expect(Community::query()->find($nigerCommunity->id))->toBeNull();
});

it('prevents a State Admin in Kogi from listing users in Lagos tenant', function (): void {
    $kogiState = State::query()->where('code', 'KG')->firstOrFail();
    $lagosState = State::query()->where('code', 'LA')->firstOrFail();

    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogiState->id]);
    $lagosTenant = Tenant::factory()->create(['slug' => 'lagos', 'state_id' => $lagosState->id]);

    RoleSeeder::seedRolesForTenant($kogiTenant->id);
    RoleSeeder::seedRolesForTenant($lagosTenant->id);

    $kogiAdmin = User::factory()->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogiState->id,
    ]);
    setPermissionsTeamId($kogiTenant->id);
    $kogiAdmin->assignRole(UserRole::StateAdmin->value);

    $lagosUser = User::factory()->create([
        'tenant_id' => $lagosTenant->id,
        'state_id' => $lagosState->id,
    ]);

    $this->actingAs($kogiAdmin);

    $listedUserIds = User::query()->pluck('id')->all();

    expect($listedUserIds)
        ->toContain($kogiAdmin->id)
        ->not->toContain($lagosUser->id);

    expect($kogiAdmin->can('view', $lagosUser))->toBeFalse();
});
