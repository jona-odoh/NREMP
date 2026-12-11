<?php

use App\Services\AssessmentService;

it('computes critical FRD for high-need unserved communities and low FRD for well-served small communities', function (): void {
    $service = app(AssessmentService::class);

    // No electricity (40) + 500 hh (10) + school+health (10) + demand 85kW (8.5) + daily outage (10) = 78.5 -> critical
    $critical = $service->calculateFrd([
        'has_electricity' => false,
        'households' => 500,
        'has_school' => true,
        'has_health_centre' => true,
        'total_demand_kw' => 85.0,
        'outage_frequency' => 'daily',
    ]);

    expect($critical['score'])->toBeGreaterThanOrEqual(75.0)
        ->and($critical['level'])->toBe('critical')
        ->and($critical['color'])->toBe('#E63946')
        ->and($critical['reason'])->toContain('Critical Need');

    // Electricity 10h/day (10) + 50 hh (1) + 0 institutions + 5kW (0.5) + never outage (0) = 11.5 -> low
    $low = $service->calculateFrd([
        'has_electricity' => true,
        'hours_per_day' => 10,
        'households' => 50,
        'total_demand_kw' => 5.0,
        'outage_frequency' => 'never',
    ]);

    expect($low['score'])->toBeLessThan(25.0)
        ->and($low['level'])->toBe('low')
        ->and($low['color'])->toBe('#2ECC71');
});
