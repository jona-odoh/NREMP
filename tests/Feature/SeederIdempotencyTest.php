<?php

use App\Models\Community;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('running DatabaseSeeder twice is idempotent with zero duplicate tenants, users, or communities', function () {
    $this->seed(DatabaseSeeder::class);

    $tenantsFirst = Tenant::query()->count();
    $usersFirst = User::query()->count();
    $communitiesFirst = Community::query()->count();

    expect($tenantsFirst)->toBeGreaterThan(0)
        ->and($usersFirst)->toBeGreaterThan(0)
        ->and($communitiesFirst)->toBeGreaterThan(0);

    $this->seed(DatabaseSeeder::class);

    expect(Tenant::query()->count())->toBe($tenantsFirst)
        ->and(User::query()->count())->toBe($usersFirst)
        ->and(Community::query()->count())->toBe($communitiesFirst);
});
