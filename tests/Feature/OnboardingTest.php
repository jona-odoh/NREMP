<?php

use App\Enums\TenantPlan;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Livewire\Platform\CreateTenant as CreateTenantComponent;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Notifications\TenantUserInvitation;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed(StateSeeder::class);
    $this->seed(RoleSeeder::class);
    app(TenantContext::class)->clear();
});

it('auto-seeds LGAs and Wards, creates State Admin, dispatches invitation, and creates default tenant roles on onboarding', function (): void {
    Notification::fake();

    $superAdmin = User::factory()->create(['tenant_id' => null]);
    setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);
    $superAdmin->assignRole(UserRole::SuperAdmin->value);

    $kogi = State::query()->where('code', 'KG')->firstOrFail();

    $this->actingAs($superAdmin);

    Livewire::test(CreateTenantComponent::class)
        ->set('name', 'Kogi State Rural Electrification Agency')
        ->set('state_id', $kogi->id)
        ->set('slug', 'kogi-pilot')
        ->set('admin_name', 'Engr. Suleiman Musa')
        ->set('admin_email', 'suleiman@kogi.remp.com.ng')
        ->set('plan', TenantPlan::State->value)
        ->set('contact_phone', '+2348031234567')
        ->call('save')
        ->assertHasNoErrors();

    $tenant = Tenant::query()->where('slug', 'kogi-pilot')->firstOrFail();

    expect($tenant->status)->toBe(TenantStatus::Active)
        ->and($tenant->state_id)->toBe($kogi->id);

    // Kogi has 21 official LGAs
    $lgaCount = Lga::withoutGlobalScope(TenantScope::class)
        ->where('tenant_id', $tenant->id)
        ->count();
    expect($lgaCount)->toBe(21);

    // Pilot wards seeded for Okene (11), Idah (10), Kabba/Bunu (15) + 18 * 5 = 126 wards
    $wardCount = Ward::withoutGlobalScope(TenantScope::class)
        ->where('tenant_id', $tenant->id)
        ->count();
    expect($wardCount)->toBe(126);

    // State Admin created with State Admin role in tenant team
    $admin = User::withoutGlobalScope(TenantScope::class)
        ->where('email', 'suleiman@kogi.remp.com.ng')
        ->firstOrFail();

    expect($admin->tenant_id)->toBe($tenant->id)
        ->and($admin->hasRoleInTenant(UserRole::StateAdmin, $tenant->id))->toBeTrue();

    Notification::assertSentTo($admin, TenantUserInvitation::class);

    // All 5 tenant roles exist for this tenant
    $tenantRoleNames = Role::query()
        ->where('tenant_id', $tenant->id)
        ->pluck('name')
        ->all();

    expect($tenantRoleNames)->toContain(
        UserRole::StateAdmin->value,
        UserRole::LgaOfficer->value,
        UserRole::FieldCollector->value,
        UserRole::EnergyAnalyst->value,
        UserRole::StakeholderViewer->value,
    );
});
