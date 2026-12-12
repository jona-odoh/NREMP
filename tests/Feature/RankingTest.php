<?php

use App\Services\PrioritisationService;

test('ranking orders 5 communities with tie-breakers FRD DESC, households DESC, cost_per_household ASC and tracks rank_within_state', function () {
    $service = app(PrioritisationService::class);

    $entries = [
        ['community_id' => 1, 'state_id' => 10, 'total_score' => 70.0, 'frd_score' => 80.0, 'households' => 300, 'cost_per_household' => 60000.0],
        ['community_id' => 2, 'state_id' => 10, 'total_score' => 85.0, 'frd_score' => 90.0, 'households' => 500, 'cost_per_household' => 50000.0],
        ['community_id' => 3, 'state_id' => 20, 'total_score' => 70.0, 'frd_score' => 85.0, 'households' => 200, 'cost_per_household' => 70000.0],
        ['community_id' => 4, 'state_id' => 20, 'total_score' => 70.0, 'frd_score' => 80.0, 'households' => 300, 'cost_per_household' => 40000.0],
        ['community_id' => 5, 'state_id' => 10, 'total_score' => 50.0, 'frd_score' => 55.0, 'households' => 100, 'cost_per_household' => 80000.0],
    ];

    $ranked = $service->rankEntries($entries);

    // Expected order:
    // #1: community 2 (score 85, state 10 -> state rank 1)
    // #2: community 3 (score 70, FRD 85 > 80, state 20 -> state rank 1)
    // #3: community 4 (score 70, FRD 80, HH 300, cost 40k < 60k, state 20 -> state rank 2)
    // #4: community 1 (score 70, FRD 80, HH 300, cost 60k, state 10 -> state rank 2)
    // #5: community 5 (score 50, state 10 -> state rank 3)
    expect(array_column($ranked, 'community_id'))->toBe([2, 3, 4, 1, 5])
        ->and(array_column($ranked, 'rank'))->toBe([1, 2, 3, 4, 5])
        ->and(array_column($ranked, 'rank_within_state'))->toBe([1, 1, 2, 2, 3]);
});
