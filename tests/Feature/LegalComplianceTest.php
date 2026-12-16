<?php

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\DeletionRequest;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\DeletionService;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('legal pages, cookie banner, and zero third-party analytics trackers are enforced on public pages', function () {
    $this->get('/privacy')
        ->assertOk()
        ->assertSee('Data We Collect')
        ->assertSee('Data We Never Collect or Share')
        ->assertSee('We do not accept public reports')
        ->assertSee('No third-party trackers in v2.0')
        ->assertSee('Image Licensing')
        ->assertSee('Last updated: December 2026');

    $this->get('/terms')
        ->assertOk()
        ->assertSee('Refund Policy')
        ->assertSee('30 calendar days')
        ->assertSee('Federal Republic of Nigeria');

    $this->get('/cookies')
        ->assertOk()
        ->assertSee('XSRF-TOKEN')
        ->assertSee('no third-party analytics in v2.0');

    $this->get('/refund-policy')
        ->assertOk()
        ->assertSee('For billing enquiries, contact us via')
        ->assertDontSee('negotiate');

    $homeHtml = (string) $this->get('/')->assertOk()->getContent();
    expect($homeHtml)->toContain('role="dialog"');
    expect($homeHtml)->toContain('remp_cookie_consent');
    expect($homeHtml)->toContain('We use essential cookies to keep you logged in.');
    expect($homeHtml)->not->toContain('googletagmanager');
    expect($homeHtml)->not->toContain('fbevents.js');
    expect($homeHtml)->not->toContain('hotjar');
});

test('deletion request workflow anonymises user profile cleanly', function () {
    $platform = Tenant::query()->create([
        'name' => 'Decision Support Platform',
        'slug' => 'platform',
        'tenant_type' => TenantType::Platform,
        'status' => TenantStatus::Active,
        'plan' => 'federal',
        'contact_email' => 'super@redss.com.ng',
    ]);
    RoleSeeder::seedRolesForTenant($platform->id);

    $superAdmin = User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => null,
        'name' => 'Super Admin',
        'email' => 'superadmin@redss.com.ng',
        'password' => bcrypt('password'),
        'status' => UserStatus::Active,
    ]);
    setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);
    Role::query()->firstOrCreate([
        'name' => UserRole::SuperAdmin->value,
        'guard_name' => 'web',
        'tenant_id' => TenantContext::FEDERAL_TEAM_ID,
    ]);
    $superAdmin->assignRole(UserRole::SuperAdmin->value);

    $state = State::factory()->create(['name' => 'Kogi', 'slug' => 'kogi', 'code' => 'KG']);

    $user = User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $platform->id,
        'state_id' => $state->id,
        'name' => 'Chidi Okafor',
        'email' => 'chidi@example.com',
        'phone' => '+2348039991111',
        'password' => bcrypt('password'),
        'status' => UserStatus::Active,
    ]);

    $service = app(DeletionService::class);
    $req = $service->requestDeletion($user, 'No longer using platform');
    expect($req->status)->toBe(DeletionRequest::STATUS_PENDING);

    $completed = $service->approveAndAnonymise($req, $superAdmin);
    expect($completed->status)->toBe(DeletionRequest::STATUS_COMPLETED);
    expect($completed->completed_at)->not->toBeNull();

    $user->refresh();
    expect($user->name)->toBe('Deleted User');
    expect($user->email)->toBe("deleted-{$user->id}@deleted.local");
    expect($user->phone)->toBeNull();

    $this->actingAs($superAdmin)
        ->get('/super-admin/deletion-requests')
        ->assertOk()
        ->assertSee('Data Deletion Requests');
});
