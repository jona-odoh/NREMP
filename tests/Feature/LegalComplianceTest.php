<?php

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\DeletionRequest;
use App\Models\Lga;
use App\Models\PublicReport;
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
        ->assertSee('7 calendar days')
        ->assertSee('7 to 14 business days');

    $homeHtml = (string) $this->get('/')->assertOk()->getContent();
    expect($homeHtml)->toContain('role="dialog"');
    expect($homeHtml)->toContain('remp_cookie_consent');
    expect($homeHtml)->toContain('We use essential cookies to keep you logged in.');
    expect($homeHtml)->not->toContain('googletagmanager');
    expect($homeHtml)->not->toContain('fbevents.js');
    expect($homeHtml)->not->toContain('hotjar');
});

test('public report form collects only necessary data and does not ask for NIN or BVN', function () {
    $html = (string) $this->get('/report')->assertOk()->getContent();

    expect($html)->not->toMatch('/name=["\']nin["\']/i');
    expect($html)->not->toMatch('/name=["\']bvn["\']/i');
    expect($html)->not->toContain('Bank Verification Number');
    expect($html)->not->toContain('National Identification Number');
});

test('deletion request workflow anonymises user profile and reporter contact fields while preserving community report', function () {
    $platform = Tenant::query()->create([
        'name' => 'REMP Platform',
        'slug' => 'platform',
        'tenant_type' => TenantType::Platform,
        'status' => TenantStatus::Active,
        'plan' => 'federal',
        'contact_email' => 'super@remp.com.ng',
    ]);
    RoleSeeder::seedRolesForTenant($platform->id);

    $superAdmin = User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => null,
        'name' => 'Super Admin',
        'email' => 'superadmin@remp.com.ng',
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
    $lga = Lga::factory()->create(['state_id' => $state->id, 'name' => 'Okene', 'slug' => 'okene']);

    $user = User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $platform->id,
        'state_id' => $state->id,
        'name' => 'Chidi Okafor',
        'email' => 'chidi@example.com',
        'phone' => '+2348039991111',
        'password' => bcrypt('password'),
        'status' => UserStatus::Active,
    ]);

    $report = PublicReport::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $platform->id,
        'state_id' => $state->id,
        'lga_id' => $lga->id,
        'tracking_code' => 'NG-KG-2026-000777',
        'reporter_name' => 'Chidi Okafor',
        'reporter_phone' => '+2348039991111',
        'reporter_email' => 'chidi@example.com',
        'reporter_type' => 'resident',
        'has_electricity' => false,
        'electricity_source' => 'none',
        'outage_frequency' => 'daily',
        'main_challenge' => 'No grid supply for community water pump.',
        'priority_need' => 'water_pumping',
        'status' => 'pending',
        'source' => 'web',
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

    $report->refresh();
    expect($report->reporter_name)->toBe('Anonymised Reporter');
    expect($report->reporter_phone)->toBeNull();
    expect($report->reporter_email)->toBeNull();
    expect($report->tracking_code)->toBe('NG-KG-2026-000777');

    $this->actingAs($superAdmin)
        ->get('/super-admin/deletion-requests')
        ->assertOk()
        ->assertSee('Data Deletion Requests');
});
