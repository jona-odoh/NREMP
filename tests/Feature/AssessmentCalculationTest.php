<?php

use App\Services\AssessmentService;

it('calculates exact household load, connected load, diversified demand, loss, total demand, and daily energy', function (): void {
    $service = app(AssessmentService::class);

    $appliances = [
        ['name' => 'LED Bulb', 'wattage' => 10, 'quantity_per_household' => 3, 'hours_per_day' => 5],
        ['name' => 'Fan', 'wattage' => 75, 'quantity_per_household' => 1, 'hours_per_day' => 8],
        ['name' => 'Phone Charger', 'wattage' => 5, 'quantity_per_household' => 1, 'hours_per_day' => 3],
    ];

    $hh = $service->calculateHouseholdLoad($appliances);
    expect($hh['household_connected_load_watts'])->toBe(110.0);

    $result = $service->calculateCommunityDemand(
        households: 100,
        appliances: $appliances,
        settlementDensity: 'dense',
        parameters: $service->federalDefaultParameters(),
        solarProfile: ['peak_sun_hours' => 5.5],
    );

    expect($result['total_connected_load_kw'])->toBe(11.0)
        ->and($result['coincidence_factor_used'])->toBe(0.75)
        ->and($result['diversified_demand_kw'])->toBe(8.25)
        ->and($result['distribution_loss_kw'])->toBe(0.825)
        ->and($result['total_demand_kw'])->toBe(9.075)
        ->and($result['daily_energy_kwh'])->toBe(76.5)
        ->and($result['monthly_energy_kwh'])->toBe(2295.0)
        ->and($result['yearly_energy_kwh'])->toBe(27922.5);
});
