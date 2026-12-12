<?php

use App\Services\PrioritisationService;

test('prioritisation scoring calculates exact weighted sub-scores and total', function () {
    $service = app(PrioritisationService::class);

    // FRD 80 * 0.30 = 24.0
    // HH 500 -> (500/1000*100)*0.25 = 12.5
    // 3 institution types -> (3 * 100/6) * 0.20 = 50 * 0.20 = 10.0
    // Cost/HH 50,000 -> (100 - 50000/5000) * 0.15 = 90 * 0.15 = 13.5
    // Feasibility 80 * 0.10 = 8.0
    // Total = 68.0
    $result = $service->scoreCommunity([
        'frd_score' => 80,
        'households' => 500,
        'institution_types_count' => 3,
        'cost_per_household' => 50000,
        'feasibility_score' => 80,
    ]);

    expect($result['score_need'])->toBe(24.0)
        ->and($result['score_population'])->toBe(12.5)
        ->and($result['score_institutions'])->toBe(10.0)
        ->and($result['score_cost_effectiveness'])->toBe(13.5)
        ->and($result['score_feasibility'])->toBe(8.0)
        ->and($result['equity_bonus'])->toBe(0.0)
        ->and($result['total_score'])->toBe(68.0);
});

test('prioritisation scoring caps population at 1000 households and cost-effectiveness at 0 for 500k+', function () {
    $service = app(PrioritisationService::class);

    $result = $service->scoreCommunity([
        'frd_score' => 100,
        'households' => 2500,
        'institution_types_count' => 6,
        'cost_per_household' => 600000,
        'feasibility_score' => 100,
    ]);

    expect($result['score_population'])->toBe(25.0)
        ->and($result['score_institutions'])->toBe(20.0)
        ->and($result['score_cost_effectiveness'])->toBe(0.0)
        ->and($result['total_score'])->toBe(85.0);
});
