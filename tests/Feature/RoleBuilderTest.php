<?php

use App\Livewire\SuperAdmin\RoleBuilder;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('Super Admin creates dynamic role Test Analyst with only reports.view and assessments.view and cannot delete role while assigned', function () {
    $this->seed(RoleSeeder::class);

    $state = State::factory()->create(['code' => 'KG']);
    $tenant = Tenant::factory()->create(['state_id' => $state->id, 'slug' => 'kogi']);
    app(SubscriptionService::class)->createTrial($tenant);

    $superAdmin = User::factory()->create(['tenant_id' => null, 'state_id' => null]);
    setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);
    $superAdmin->assignRole('Super Admin');

    Livewire::actingAs($superAdmin)
        ->test(RoleBuilder::class)
        ->set('roleName', 'Test Analyst')
        ->set('targetTenantId', $tenant->id)
        ->set('selectedPermissions', ['dashboard.view', 'reports.view', 'assessments.view'])
        ->call('saveRole');

    $role = Role::query()->where('tenant_id', $tenant->id)->where('name', 'Test Analyst')->first();
    expect($role)->not->toBeNull();

    $analyst = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
    setPermissionsTeamId($tenant->id);
    $analyst->assignRole('Test Analyst');

    expect($analyst->can('reports.view'))->toBeTrue()
        ->and($analyst->can('assessments.view'))->toBeTrue()
        ->and($analyst->can('recommendations.add'))->toBeFalse()
        ->and($analyst->can('subscriptions.view'))->toBeFalse();

    // Deleting role while assigned is blocked
    Livewire::actingAs($superAdmin)
        ->test(RoleBuilder::class)
        ->call('deleteRole', $role->id);

    expect(Role::query()->find($role->id))->not->toBeNull();
});
