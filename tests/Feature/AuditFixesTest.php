<?php

use App\Enums\UserRole;
use App\Models\InvestmentPlan;
use App\Models\PrioritisationRun;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Services\GeographyLookupService;
use App\Services\SubscriptionService;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

test('GeographyLookupService::getStates returns Collection of plain arrays on both cold and cached calls without __PHP_Incomplete_Class', function () {
    Cache::flush();
    $this->seed(StateSeeder::class);

    $service = app(GeographyLookupService::class);

    $cold = $service->getStates();
    $cached = $service->getStates();

    expect($cold)->toBeInstanceOf(Collection::class)
        ->and($cached)->toBeInstanceOf(Collection::class)
        ->and($cold->count())->toBe(37)
        ->and($cached->count())->toBe(37)
        ->and($cached->first())->toBeArray()
        ->and($cached->first())->toHaveKeys(['id', 'name', 'code', 'slug']);
});

test('GET /plans/{plan} and /prioritisation/{run} render Livewire detail components without TypeError', function () {
    $state = State::factory()->create(['code' => 'KG']);
    $tenant = Tenant::factory()->create(['state_id' => $state->id, 'slug' => 'kogi']);
    app(SubscriptionService::class)->createTrial($tenant);

    $this->seed(RoleSeeder::class);
    RoleSeeder::seedRolesForTenant($tenant->id);

    $admin = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
    setPermissionsTeamId($tenant->id);
    $admin->assignRole(UserRole::StateAdmin->value);

    $run = PrioritisationRun::factory()->create([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'created_by' => $admin->id,
    ]);

    $plan = InvestmentPlan::factory()->create([
        'tenant_id' => $tenant->id,
        'state_id' => $state->id,
        'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get("/plans/{$plan->id}")
        ->assertOk()
        ->assertSee($plan->name);

    $this->actingAs($admin)
        ->get("/prioritisation/{$run->id}")
        ->assertOk()
        ->assertSee($run->name);
});
