<?php

use App\Services\CostingService;

it('computes logistics multipliers for riverine + remote grid vs flat + nearby grid', function (): void {
    $costing = app(CostingService::class);

    // Riverine (1.35) * >50km (1.15) = 1.5525
    expect($costing->calculateLogisticsMultiplier('riverine', 65.0, 'safe'))
        ->toBe(1.5525);

    // Flat (1.0) * <5km (1.0) * safe (1.0) = 1.0
    expect($costing->calculateLogisticsMultiplier('flat', 3.0, 'safe'))
        ->toBe(1.0);
});
