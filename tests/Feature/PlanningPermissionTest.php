<?php

use App\Enums\PrioritisationStatus;
use App\Enums\UserRole;
use App\Models\PrioritisationRun;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PrioritisationService;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

test('planning permissions restrict national runs to Federal, state runs to own state, and stakeholder viewers to published runs', function () {
    $kogi = State::factory()->create(['code' => 'KG']);
    $niger = State::factory()->create(['code' => 'NG']);

    $kogiTenant = Tenant::factory()->create(['state_id' => $kogi->id, 'slug' => 'kogi']);
    $nigerTenant = Tenant::factory()->create(['state_id' => $niger->id, 'slug' => 'niger']);

    RoleSeeder::seedRolesForTenant($kogiTenant->id);
    RoleSeeder::seedRolesForTenant($nigerTenant->id);
    RoleSeeder::seedFederalRoles();

    $federal = User::factory()->create(['tenant_id' => null, 'state_id' => null]);
    setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);
    $federal->assignRole(UserRole::SuperAdmin->value);

    $kogiAdmin = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    setPermissionsTeamId($kogiTenant->id);
    $kogiAdmin->assignRole(UserRole::StateAdmin->value);

    $lgaOfficer = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    $lgaOfficer->assignRole(UserRole::LgaOfficer->value);

    $viewer = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    $viewer->assignRole(UserRole::StakeholderViewer->value);

    $service = app(PrioritisationService::class);

    // LGA Officer and State Admin CANNOT create national run
    expect(fn () => $service->createRun($lgaOfficer, ['name' => 'Illegal National', 'scope' => 'national']))
        ->toThrow(AuthorizationException::class);

    expect(fn () => $service->createRun($kogiAdmin, ['name' => 'Illegal National', 'scope' => 'national']))
        ->toThrow(AuthorizationException::class);

    // State Admin CANNOT create State run for Niger
    expect(fn () => $service->createRun($kogiAdmin, ['name' => 'Illegal Niger', 'scope' => 'state', 'state_id' => $niger->id]))
        ->toThrow(AuthorizationException::class);

    // Federal Super Admin CAN create national run
    $nationalRun = $service->createRun($federal, ['name' => 'National 2027', 'scope' => 'national']);
    expect($nationalRun->tenant_id)->toBeNull();

    // State Admin CAN create own State run
    $kogiRun = $service->createRun($kogiAdmin, [
        'name' => 'Kogi 2027',
        'scope' => 'state',
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
    ]);
    expect($kogiRun->tenant_id)->toBe($kogiTenant->id)
        ->and($kogiRun->status)->toBe(PrioritisationStatus::Draft);

    // Stakeholder Viewer CANNOT create runs, CANNOT view draft run, CAN view published run
    expect(Gate::forUser($viewer)->allows('create', [PrioritisationRun::class, 'state', $kogi->id]))->toBeFalse()
        ->and(Gate::forUser($viewer)->allows('view', $kogiRun))->toBeFalse();

    $publishedRun = $service->publishRun($kogiAdmin, $kogiRun);
    expect(Gate::forUser($viewer)->allows('view', $publishedRun))->toBeTrue();
});
