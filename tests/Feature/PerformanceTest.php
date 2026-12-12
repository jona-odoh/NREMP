<?php

use App\Services\DashboardService;
use Database\Seeders\StateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('federal dashboard loads with fewer than 20 database queries (no N+1)', function () {
    $this->seed(StateSeeder::class);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $data = app(DashboardService::class)->getFederalDashboard('all', true);
    $queryCount = count(DB::getQueryLog());

    DB::disableQueryLog();

    expect($data['state_ranking'])->toHaveCount(37)
        ->and($queryCount)->toBeLessThan(20);
});
