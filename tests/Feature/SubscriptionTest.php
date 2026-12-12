<?php

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\State;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('trial tenant accesses workspace, expired tenant redirects to /billing, and Paystack verify activates subscription', function () {
    $this->seed(RoleSeeder::class);
    $subService = app(SubscriptionService::class);
    $subService->seedDefaultPlans();

    $kogi = State::factory()->create(['code' => 'KG']);
    $niger = State::factory()->create(['code' => 'NG']);
    $kogiTenant = Tenant::factory()->create(['state_id' => $kogi->id, 'slug' => 'kogi', 'contact_email' => 'billing@kogi.gov.ng']);
    $nigerTenant = Tenant::factory()->create(['state_id' => $niger->id, 'slug' => 'niger', 'contact_email' => 'billing@niger.gov.ng']);
    RoleSeeder::seedRolesForTenant($kogiTenant->id);
    RoleSeeder::seedRolesForTenant($nigerTenant->id);

    $kogiAdmin = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    setPermissionsTeamId($kogiTenant->id);
    $kogiAdmin->assignRole(UserRole::StateAdmin->value);

    // 1. Active trial tenant can access workspace
    $trial = $subService->createTrial($kogiTenant);
    expect($subService->checkAccess($kogiTenant))->toBeTrue();

    $this->actingAs($kogiAdmin)
        ->get('/kogi/dashboard')
        ->assertOk();

    // 2. Expired trial redirects to /kogi/billing
    $trial->update([
        'status' => SubscriptionStatus::Expired,
        'trial_ends_at' => now()->subDays(2),
        'ends_at' => now()->subDays(2),
    ]);
    expect($subService->checkAccess($kogiTenant->fresh()))->toBeFalse();

    $this->actingAs($kogiAdmin)
        ->get('/kogi/dashboard')
        ->assertRedirect('/kogi/billing');

    // 3. Paystack initiate + verify with Http::fake activates subscription
    $proPlan = SubscriptionPlan::query()->where('slug', 'state-pro')->firstOrFail();

    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => ['authorization_url' => 'https://checkout.paystack.com/test123'],
        ], 200),
        'https://api.paystack.co/transaction/verify/*' => Http::response([
            'status' => true,
            'data' => ['id' => 999111, 'status' => 'success', 'channel' => 'card'],
        ], 200),
    ]);

    $paymentService = app(PaymentService::class);
    $init = $paymentService->initiatePaystack($kogiTenant, $proPlan, 'http://localhost/billing/callback');
    expect($init['authorization_url'])->toBe('https://checkout.paystack.com/test123');

    $verify = $paymentService->verifyPaystack($init['reference'], $kogiAdmin);
    expect($verify['success'])->toBeTrue()
        ->and($verify['payment']?->status)->toBe(PaymentStatus::Success)
        ->and($subService->checkAccess($kogiTenant->fresh()))->toBeTrue();

    // 4. Tenant payment isolation: Kogi admin sees only Kogi payments, Super Admin sees all
    Payment::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $nigerTenant->id,
        'reference' => 'REMP-PAY-NIGER001',
        'provider' => 'paystack',
        'amount_ngn' => 250000,
        'status' => PaymentStatus::Success,
    ]);

    app(TenantContext::class)->set($kogiTenant);
    expect(Payment::query()->count())->toBe(1)
        ->and(Payment::withoutGlobalScope(TenantScope::class)->count())->toBe(2);
});
