<?php

use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\SubscriptionExpiredNotification;
use App\Notifications\SubscriptionExpiringNotification;
use App\Services\SubscriptionService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('subscription scheduler commands notify expiring tenants and expire overdue subscriptions', function () {
    Notification::fake();
    $this->seed(RoleSeeder::class);

    $state = State::factory()->create(['code' => 'KG']);
    $tenant = Tenant::factory()->create(['state_id' => $state->id, 'slug' => 'kogi']);
    RoleSeeder::seedRolesForTenant($tenant->id);

    $admin = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
    setPermissionsTeamId($tenant->id);
    $admin->assignRole(UserRole::StateAdmin->value);

    $sub = app(SubscriptionService::class)->createTrial($tenant);

    // 1. Set ends_at to 3 days from now -> notify-expiring-subscriptions sends notification
    $sub->update(['ends_at' => now()->addDays(3)]);
    Artisan::call('remp:notify-expiring-subscriptions');
    Notification::assertSentTo($admin, SubscriptionExpiringNotification::class);

    // 2. Set ends_at in the past -> expire-subscriptions marks expired + sends notification
    $sub->update(['ends_at' => now()->subHour()]);
    Artisan::call('remp:expire-subscriptions');

    expect($sub->fresh()->status)->toBe(SubscriptionStatus::Expired);
    Notification::assertSentTo($admin, SubscriptionExpiredNotification::class);
});
