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

test('warm GET / landing page uses fewer than 5 queries, no Livewire component, and no Leaflet script', function () {
    // Prime cache on first hit
    $this->get('/')->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->get('/')->assertOk();
    $queryCount = count(DB::getQueryLog());

    DB::disableQueryLog();

    expect($queryCount)->toBeLessThan(5)
        ->and($response->getContent())->not->toContain('wire:id')
        ->and($response->getContent())->not->toContain('leaflet');
});
