<?php

namespace App\Services;

use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\Ward;
use App\Scopes\TenantScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class GeographyLookupService
{
    public function __construct(
        private readonly GeographyService $geographyService,
    ) {}

    /**
     * Caches plain arrays (never Eloquent models/collections) to prevent __PHP_Incomplete_Class.
     *
     * @return Collection<int, array{id: int, name: string, code: string, slug: string}>
     */
    public function getStates(?Tenant $tenant = null): Collection
    {
        $cacheKey = 'geo:states:'.($tenant->id ?? 'all');

        /** @var list<array{id: int, name: string, code: string, slug: string}> $rows */
        $rows = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($tenant): array {
            $states = $this->geographyService->allStates();

            if ($tenant?->state_id !== null) {
                $states = $states->where('id', $tenant->state_id)->values();
            }

            return $states->map(static fn (State $s): array => [
                'id' => $s->id,
                'name' => $s->name,
                'code' => $s->code,
                'slug' => $s->slug,
            ])->values()->all();
        });

        return Collection::make($rows);
    }

    /**
     * @return Collection<int, array{id: int, tenant_id: int|null, state_id: int, name: string, slug: string}>
     */
    public function getLgasByState(int $stateId, ?Tenant $tenant = null): Collection
    {
        $cacheKey = "geo:lgas:{$stateId}:".($tenant->id ?? 'all');

        /** @var list<array{id: int, tenant_id: int|null, state_id: int, name: string, slug: string}> $rows */
        $rows = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($stateId, $tenant): array {
            $query = $tenant !== null
                ? Lga::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)
                : Lga::withoutGlobalScope(TenantScope::class);

            return $query
                ->where('state_id', $stateId)
                ->orderBy('name')
                ->get(['id', 'tenant_id', 'state_id', 'name', 'slug'])
                ->map(static fn (Lga $l): array => [
                    'id' => $l->id,
                    'tenant_id' => $l->tenant_id,
                    'state_id' => $l->state_id,
                    'name' => $l->name,
                    'slug' => $l->slug,
                ])->values()->all();
        });

        return Collection::make($rows);
    }

    /**
     * @return Collection<int, array{id: int, tenant_id: int|null, state_id: int, lga_id: int, name: string, slug: string}>
     */
    public function getWardsByLga(int $lgaId, ?Tenant $tenant = null): Collection
    {
        $cacheKey = "geo:wards:{$lgaId}:".($tenant->id ?? 'all');

        /** @var list<array{id: int, tenant_id: int|null, state_id: int, lga_id: int, name: string, slug: string}> $rows */
        $rows = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($lgaId, $tenant): array {
            $query = $tenant !== null
                ? Ward::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)
                : Ward::withoutGlobalScope(TenantScope::class);

            return $query
                ->where('lga_id', $lgaId)
                ->orderBy('name')
                ->get(['id', 'tenant_id', 'state_id', 'lga_id', 'name', 'slug'])
                ->map(static fn (Ward $w): array => [
                    'id' => $w->id,
                    'tenant_id' => $w->tenant_id,
                    'state_id' => $w->state_id,
                    'lga_id' => $w->lga_id,
                    'name' => $w->name,
                    'slug' => $w->slug,
                ])->values()->all();
        });

        return Collection::make($rows);
    }

    /**
     * @return Collection<int, array{id: int, tenant_id: int|null, state_id: int, lga_id: int, ward_id: int, name: string, slug: string}>
     */
    public function getCommunitiesByWard(int $wardId, ?Tenant $tenant = null): Collection
    {
        $cacheKey = "geo:communities:{$wardId}:".($tenant->id ?? 'all');

        /** @var list<array{id: int, tenant_id: int|null, state_id: int, lga_id: int, ward_id: int, name: string, slug: string}> $rows */
        $rows = Cache::remember($cacheKey, now()->addMinutes(15), function () use ($wardId, $tenant): array {
            $query = $tenant !== null
                ? Community::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)
                : Community::withoutGlobalScope(TenantScope::class);

            return $query
                ->where('ward_id', $wardId)
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'tenant_id', 'state_id', 'lga_id', 'ward_id', 'name', 'slug'])
                ->map(static fn (Community $c): array => [
                    'id' => $c->id,
                    'tenant_id' => $c->tenant_id,
                    'state_id' => $c->state_id,
                    'lga_id' => $c->lga_id,
                    'ward_id' => $c->ward_id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                ])->values()->all();
        });

        return Collection::make($rows);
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
