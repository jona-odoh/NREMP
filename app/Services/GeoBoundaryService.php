<?php

namespace App\Services;

use App\Models\GeoBoundary;
use App\Models\MapCache;

class GeoBoundaryService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function getBoundary(string $level, int $id): ?array
    {
        $column = match ($level) {
            'state' => 'state_id',
            'lga' => 'lga_id',
            'ward' => 'ward_id',
            default => 'id',
        };

        $boundary = GeoBoundary::query()
            ->where('level', $level)
            ->where($column, $id)
            ->first();

        return $boundary?->geojson;
    }

    /**
     * Returns FeatureCollection of all 37 State boundaries, cached 24h in map_cache.
     *
     * @return array<string, mixed>
     */
    public function getStateBoundaries(): array
    {
        $cacheKey = 'boundaries:states:all';

        return $this->rememberInMapCache($cacheKey, null, 24 * 60, function (): array {
            $boundaries = GeoBoundary::query()
                ->where('level', 'state')
                ->orderBy('name')
                ->get();

            $features = [];
            foreach ($boundaries as $boundary) {
                $feature = $boundary->geojson;
                $feature['properties'] = array_merge(
                    is_array($feature['properties'] ?? null) ? $feature['properties'] : [],
                    [
                        'id' => $boundary->state_id,
                        'name' => $boundary->name,
                        'code' => $boundary->code,
                        'level' => 'state',
                        'centroid_lat' => (float) $boundary->centroid_lat,
                        'centroid_lng' => (float) $boundary->centroid_lng,
                    ],
                );
                $features[] = $feature;
            }

            return [
                'type' => 'FeatureCollection',
                'features' => $features,
            ];
        });
    }

    /**
     * Returns FeatureCollection of LGA boundaries for a State, cached 24h in map_cache.
     *
     * @return array<string, mixed>
     */
    public function getLgaBoundaries(int $stateId): array
    {
        $tenantId = $this->tenantContext->id();
        $cacheKey = sprintf('boundaries:lgas:%d:t%s', $stateId, $tenantId !== null ? (string) $tenantId : 'all');

        return $this->rememberInMapCache($cacheKey, $tenantId, 24 * 60, function () use ($stateId, $tenantId): array {
            $boundaries = GeoBoundary::query()
                ->where('level', 'lga')
                ->where('state_id', $stateId)
                ->when($tenantId !== null, function ($q) use ($tenantId): void {
                    $q->where(function ($sub) use ($tenantId): void {
                        $sub->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
                    });
                })
                ->orderBy('name')
                ->get();

            $features = [];
            foreach ($boundaries as $boundary) {
                $feature = $boundary->geojson;
                $feature['properties'] = array_merge(
                    is_array($feature['properties'] ?? null) ? $feature['properties'] : [],
                    [
                        'id' => $boundary->lga_id,
                        'state_id' => $boundary->state_id,
                        'name' => $boundary->name,
                        'code' => $boundary->code,
                        'level' => 'lga',
                        'centroid_lat' => (float) $boundary->centroid_lat,
                        'centroid_lng' => (float) $boundary->centroid_lng,
                    ],
                );
                $features[] = $feature;
            }

            return [
                'type' => 'FeatureCollection',
                'features' => $features,
            ];
        });
    }

    /**
     * @param  callable(): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    public function rememberInMapCache(string $cacheKey, ?int $tenantId, int $ttlMinutes, callable $callback): array
    {
        $cached = MapCache::query()
            ->where('cache_key', $cacheKey)
            ->where('expires_at', '>', now())
            ->first();

        if ($cached !== null) {
            return $cached->payload;
        }

        $payload = $callback();

        MapCache::query()->updateOrCreate(
            ['cache_key' => $cacheKey],
            [
                'tenant_id' => $tenantId,
                'payload' => $payload,
                'expires_at' => now()->addMinutes($ttlMinutes),
            ],
        );

        return $payload;
    }

    public function clearCacheForTenant(?int $tenantId = null): void
    {
        MapCache::query()
            ->where(function ($q) use ($tenantId): void {
                $q->whereNull('tenant_id');
                if ($tenantId !== null) {
                    $q->orWhere('tenant_id', $tenantId);
                }
            })
            ->delete();
    }
}
