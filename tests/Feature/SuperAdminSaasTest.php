<?php

use App\Enums\TenantType;
use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SuperAdminService;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;
use Database\Seeders\TenantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

test('SaaS hierarchy seeds Platform > Federal > State, Super Admin sees platform dashboard, and suspended tenant gets 403', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(StateSeeder::class);
    $this->seed(TenantSeeder::class);

    $platform = Tenant::query()->where('slug', 'platform')->firstOrFail();
    $federal = Tenant::query()->where('slug', 'federal')->firstOrFail();
    $kogi = Tenant::query()->where('slug', 'kogi')->firstOrFail();

    expect($platform->tenant_type)->toBe(TenantType::Platform)
        ->and($federal->tenant_type)->toBe(TenantType::Federal)
        ->and($federal->parent_tenant_id)->toBe($platform->id)
        ->and($kogi->tenant_type)->toBe(TenantType::State)
        ->and($kogi->parent_tenant_id)->toBe($federal->id);

    $superAdmin = User::query()->where('email', 'admin@remp.com.ng')->firstOrFail();
    $this->actingAs($superAdmin)
        ->get('/super-admin/dashboard')
        ->assertOk()
        ->assertSee('Rural Electrification Decision Support System');

    // Switch tenant logs activity
    $service = app(SuperAdminService::class);
    $service->logTenantSwitch($superAdmin, $kogi);
    expect(Activity::query()->where('description', "Super Admin switched to tenant {$kogi->name}")->exists())->toBeTrue();

    // Suspend Kogi tenant -> Kogi user gets 403 suspended page
    $service->suspendTenant($superAdmin, $kogi, 'Non-payment');

    $stateUser = User::factory()->create(['tenant_id' => $kogi->id, 'state_id' => $kogi->state_id]);
    setPermissionsTeamId($kogi->id);
    $stateUser->assignRole(UserRole::StateAdmin->value);

    $this->actingAs($stateUser)
        ->get('/kogi/dashboard')
        ->assertForbidden()
        ->assertSee('Your workspace is suspended');
});
