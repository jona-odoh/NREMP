<?php

use App\Services\AssessmentService;

it('applies distinct coincidence factors for dispersed (0.60), clustered (0.70), and dense (0.75) settlements', function (): void {
    $service = app(AssessmentService::class);
    $params = $service->federalDefaultParameters();
    $solar = ['peak_sun_hours' => 5.5];
    $appliances = [
        ['name' => 'LED Bulb', 'wattage' => 10, 'quantity_per_household' => 3, 'hours_per_day' => 5],
        ['name' => 'Fan', 'wattage' => 75, 'quantity_per_household' => 1, 'hours_per_day' => 8],
        ['name' => 'Phone Charger', 'wattage' => 5, 'quantity_per_household' => 1, 'hours_per_day' => 3],
    ];

    $dispersed = $service->calculateCommunityDemand(100, $appliances, 'dispersed', $params, $solar);
    $clustered = $service->calculateCommunityDemand(100, $appliances, 'clustered', $params, $solar);
    $dense = $service->calculateCommunityDemand(100, $appliances, 'dense', $params, $solar);

    expect($dispersed['coincidence_factor_used'])->toBe(0.60)
        ->and($clustered['coincidence_factor_used'])->toBe(0.70)
        ->and($dense['coincidence_factor_used'])->toBe(0.75)
        ->and($dispersed['total_demand_kw'])->toBeLessThan($clustered['total_demand_kw'])
        ->and($clustered['total_demand_kw'])->toBeLessThan($dense['total_demand_kw']);
});
