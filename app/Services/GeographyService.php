<?php

namespace App\Services;

use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\Ward;
use App\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Collection;

class GeographyService
{
    /**
     * @return Collection<int, State>
     */
    public function allStates(): Collection
    {
        return State::query()
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Lga>
     */
    public function lgasForState(int $stateId, bool $bypassTenantScope = false): Collection
    {
        $query = $bypassTenantScope
            ? Lga::withoutGlobalScope(TenantScope::class)
            : Lga::query();

        return $query
            ->where('state_id', $stateId)
            ->withCount('wards', 'communities')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Ward>
     */
    public function wardsForLga(int $lgaId, bool $bypassTenantScope = false): Collection
    {
        $query = $bypassTenantScope
            ? Ward::withoutGlobalScope(TenantScope::class)
            : Ward::query();

        return $query
            ->where('lga_id', $lgaId)
            ->withCount('communities')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Community>
     */
    public function communitiesForWard(int $wardId, bool $bypassTenantScope = false): Collection
    {
        $query = $bypassTenantScope
            ? Community::withoutGlobalScope(TenantScope::class)
            : Community::query();

        return $query
            ->where('ward_id', $wardId)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array{states: int, lgas: int, wards: int, communities: int}
     */
    public function nationalSummary(): array
    {
        return [
            'states' => State::query()->count(),
            'lgas' => Lga::withoutGlobalScope(TenantScope::class)->count(),
            'wards' => Ward::withoutGlobalScope(TenantScope::class)->count(),
            'communities' => Community::withoutGlobalScope(TenantScope::class)->count(),
        ];
    }

    /**
     * @return array{lgas: int, wards: int, communities: int}
     */
    public function tenantSummary(Tenant $tenant): array
    {
        return [
            'lgas' => Lga::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->count(),
            'wards' => Ward::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->count(),
            'communities' => Community::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->count(),
        ];
    }
}
