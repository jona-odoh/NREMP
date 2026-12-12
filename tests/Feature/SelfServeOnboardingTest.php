<?php

use App\Enums\SubscriptionStatus;
use App\Enums\TenantType;
use App\Models\State;
use App\Models\Tenant;
use App\Notifications\OnboardingEmailVerificationNotification;
use App\Services\OnboardingService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('self-serve onboarding creates tenant, user, trial subscription, verifies email via signed link, blocks state double-booking, and handles slug collisions', function () {
    Notification::fake();
    $this->seed(RoleSeeder::class);

    $kaduna = State::factory()->create(['code' => 'KD', 'name' => 'Kaduna']);
    $service = app(OnboardingService::class);

    // 1. Complete onboarding for Kaduna
    $res = $service->createTenantFromOnboarding([
        'organisation_name' => 'Kaduna State REA',
        'tenant_type' => 'state',
        'state_id' => $kaduna->id,
        'contact_name' => 'Amina Bello',
        'contact_email' => 'amina@kaduna.gov.ng',
        'contact_phone' => '+2348031234567',
        'password' => 'SecurePass123',
    ]);

    expect($res['tenant']->slug)->toBe('kaduna-state-rea')
        ->and($res['tenant']->tenant_type)->toBe(TenantType::State)
        ->and($res['subscription']->status)->toBe(SubscriptionStatus::Trial)
        ->and($res['user']->email_verified_at)->toBeNull();

    Notification::assertSentTo($res['user'], OnboardingEmailVerificationNotification::class);

    // 2. Clicking signed email verification URL activates user & redirects to Step 4
    $this->get($res['verification_url'])
        ->assertRedirect('/register-tenant?step=4');

    expect($res['user']->fresh()->email_verified_at)->not->toBeNull();

    // 3. State double-booking is blocked
    expect(fn () => $service->createTenantFromOnboarding([
        'organisation_name' => 'Another Kaduna Agency',
        'tenant_type' => 'state',
        'state_id' => $kaduna->id,
        'contact_name' => 'Other User',
        'contact_email' => 'other@kaduna.gov.ng',
        'contact_phone' => '+2348039999999',
        'password' => 'SecurePass123',
    ]))->toThrow(ValidationException::class);

    // 4. Slug collision appends -2
    $partner = $service->createTenantFromOnboarding([
        'organisation_name' => 'Kaduna State REA',
        'tenant_type' => 'partner',
        'contact_name' => 'Partner Lead',
        'contact_email' => 'partner@ngo.org',
        'contact_phone' => '+2348035555555',
        'password' => 'SecurePass123',
    ]);

    expect($partner['tenant']->slug)->toBe('kaduna-state-rea-2')
        ->and(Tenant::query()->where('slug', 'kaduna-state-rea-2')->exists())->toBeTrue();
});
