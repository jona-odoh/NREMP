<?php

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('GET /pricing and GET /report return 404, navbar hides Pricing, and /billing shows neutral billing page without negotiation or Paystack checkout', function () {
    $this->get('/pricing')->assertNotFound();
    $this->get('/report')->assertNotFound();

    $home = $this->get('/')->assertOk();
    $home->assertDontSee('>Pricing<', false)
        ->assertDontSee('Start Free Trial')
        ->assertDontSee('250,000')
        ->assertSee('Rural Electrification Decision Support System')
        ->assertSee('Request a Demo');

    $tenant = Tenant::query()->create([
        'name' => 'Kogi State REA',
        'slug' => 'kogi',
        'tenant_type' => TenantType::State,
        'status' => TenantStatus::Active,
        'plan' => 'state',
        'contact_email' => 'kogi@redss.com.ng',
    ]);
    RoleSeeder::seedRolesForTenant($tenant->id);

    $admin = User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id,
        'name' => 'Kogi Admin',
        'email' => 'kogi@redss.com.ng',
        'password' => bcrypt('password'),
        'status' => UserStatus::Active,
    ]);
    setPermissionsTeamId($tenant->id);
    $admin->assignRole(UserRole::StateAdmin->value);

    $this->actingAs($admin)
        ->get('/billing')
        ->assertOk()
        ->assertSee('Billing')
        ->assertSee('Request Refund')
        ->assertSee('Request Data Deletion')
        ->assertSee('Contact Us')
        ->assertDontSee('Negotiated Agreement')
        ->assertDontSee('We negotiate')
        ->assertDontSee('Pay via Paystack')
        ->assertDontSee('Pay Now');
});
