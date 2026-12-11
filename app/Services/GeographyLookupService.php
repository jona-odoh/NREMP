<?php

namespace App\Services;

use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\Ward;
use App\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class GeographyLookupService
{
    public function __construct(
        private readonly GeographyService $geographyService,
    ) {}

    /**
     * @return Collection<int, State>
     */
    public function getStates(?Tenant $tenant = null): Collection
    {
        $cacheKey = 'geo:states:'.($tenant->id ?? 'all');

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($tenant): Collection {
            $states = $this->geographyService->allStates();

            if ($tenant?->state_id !== null) {
                return $states->where('id', $tenant->state_id)->values();
            }

            return $states;
        });
    }

    /**
     * @return Collection<int, Lga>
     */
    public function getLgasByState(int $stateId, ?Tenant $tenant = null): Collection
    {
        $cacheKey = "geo:lgas:{$stateId}:".($tenant->id ?? 'all');

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($stateId, $tenant): Collection {
            $query = $tenant !== null
                ? Lga::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)
                : Lga::withoutGlobalScope(TenantScope::class);

            return $query
                ->where('state_id', $stateId)
                ->orderBy('name')
                ->get(['id', 'tenant_id', 'state_id', 'name', 'slug']);
        });
    }

    /**
     * @return Collection<int, Ward>
     */
    public function getWardsByLga(int $lgaId, ?Tenant $tenant = null): Collection
    {
        $cacheKey = "geo:wards:{$lgaId}:".($tenant->id ?? 'all');

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($lgaId, $tenant): Collection {
            $query = $tenant !== null
                ? Ward::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)
                : Ward::withoutGlobalScope(TenantScope::class);

            return $query
                ->where('lga_id', $lgaId)
                ->orderBy('name')
                ->get(['id', 'tenant_id', 'state_id', 'lga_id', 'name', 'slug']);
        });
    }

    /**
     * @return Collection<int, Community>
     */
    public function getCommunitiesByWard(int $wardId, ?Tenant $tenant = null): Collection
    {
        $cacheKey = "geo:communities:{$wardId}:".($tenant->id ?? 'all');

        return Cache::remember($cacheKey, now()->addMinutes(15), function () use ($wardId, $tenant): Collection {
            $query = $tenant !== null
                ? Community::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)
                : Community::withoutGlobalScope(TenantScope::class);

            return $query
                ->where('ward_id', $wardId)
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'tenant_id', 'state_id', 'lga_id', 'ward_id', 'name', 'slug']);
        });
    }

    /**
     * @return Collection<int, Community>
     */
    public function searchCommunityByName(
        string $search,
        ?int $stateId = null,
        ?int $lgaId = null,
        ?Tenant $tenant = null,
    ): Collection {
        $term = trim($search);

        $query = $tenant !== null
            ? Community::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)
            : Community::withoutGlobalScope(TenantScope::class);

        return $query
            ->when($stateId !== null, fn ($q) => $q->where('state_id', $stateId))
            ->when($lgaId !== null, fn ($q) => $q->where('lga_id', $lgaId))
            ->where('name', 'like', "%{$term}%")
            ->orderBy('name')
            ->limit(25)
            ->get();
    }
}
