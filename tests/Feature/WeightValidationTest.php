<?php

use App\Services\PrioritisationService;
use Illuminate\Validation\ValidationException;

test('weights that do not sum to 100 throw ValidationException', function () {
    $service = app(PrioritisationService::class);

    expect(fn () => $service->validateWeights([
        'need' => 40,
        'population' => 30,
        'institutions' => 20,
        'cost_effectiveness' => 15,
        'feasibility' => 10,
    ]))->toThrow(ValidationException::class);
});

test('custom valid weights 40/20/20/10/10 produce different total than default 30/25/20/15/10', function () {
    $service = app(PrioritisationService::class);

    $input = [
        'frd_score' => 90,
        'households' => 400,
        'institution_types_count' => 3,
        'cost_per_household' => 50000,
        'feasibility_score' => 70,
    ];

    $defaultScore = $service->scoreCommunity($input);
    $customWeights = [
        'need' => 40,
        'population' => 20,
        'institutions' => 20,
        'cost_effectiveness' => 10,
        'feasibility' => 10,
    ];
    $service->validateWeights($customWeights);
    $customScore = $service->scoreCommunity($input, $customWeights);

    // Default: 27 + 10 + 10 + 13.5 + 7 = 67.5
    // Custom:  36 + 8  + 10 + 9.0  + 7 = 70.0
    expect($defaultScore['total_score'])->toBe(67.5)
        ->and($customScore['total_score'])->toBe(70.0)
        ->and($customScore['total_score'])->not->toBe($defaultScore['total_score']);
});
