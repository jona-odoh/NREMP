<?php

namespace App\Actions;

use App\Models\User;
use App\Services\GisService;

class GetMapData
{
    public function __construct(
        private readonly GisService $gisService,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{communities: list<array<string, mixed>>, total_in_bounds: int}
     */
    public function execute(
        float $north,
        float $south,
        float $east,
        float $west,
        array $filters = [],
        ?User $user = null,
    ): array {
        return $this->gisService->getCommunitiesInBounds($north, $south, $east, $west, $filters, $user);
    }
}
