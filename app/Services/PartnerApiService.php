<?php

namespace App\Services;

use App\Enums\AssessmentStatus;
use App\Enums\PrioritisationStatus;
use App\Enums\RecommendationStatus;
use App\Enums\TenantType;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\PrioritisationEntry;
use App\Models\PrioritisationRun;
use App\Models\Recommendation;
use App\Models\State;
use App\Models\User;
use App\Scopes\TenantScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

class PartnerApiService
{
    public const array SCOPES = [
        'read:communities' => 'Read anonymised communities and FRD status',
        'read:assessments' => 'Read community energy demand assessments',
        'read:recommendations' => 'Read technical recommendations and CAPEX estimates',
        'read:prioritisation' => 'Read published prioritisation rankings',
        'read:reports-anonymised' => 'Read anonymised state and pipeline summaries',
    ];

    public function isPartnerToken(User $user): bool
    {
        return $user->tenant !== null && $user->tenant->tenant_type === TenantType::Partner;
    }

    public function isFederalOrSuperAdmin(User $user): bool
    {
        return $user->isSuperAdmin()
            || ($user->tenant !== null && $user->tenant->tenant_type === TenantType::Federal);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{data: list<array<string, mixed>>, meta: array{current_page: int, per_page: int, total: int}}
     */
    public function listCommunities(User $user, array $filters): array
    {
        $perPage = max(1, min(50, (int) ($filters['per_page'] ?? 20)));
        $isPartner = $this->isPartnerToken($user);
        $isNational = $this->isFederalOrSuperAdmin($user) || $isPartner;

        $query = Community::withoutGlobalScope(TenantScope::class)
            ->with(['state:id,name,code', 'lga:id,name', 'ward:id,name'])
            ->when(! $isNational && $user->tenant_id !== null, fn ($q) => $q->where('tenant_id', $user->tenant_id))
            ->when(! empty($filters['state_id']), fn ($q) => $q->where('state_id', (int) $filters['state_id']))
            ->when(! empty($filters['lga_id']), fn ($q) => $q->where('lga_id', (int) $filters['lga_id']))
            ->orderBy('id');

        $paginator = $query->paginate($perPage);
        $communityIds = collect($paginator->items())->pluck('id')->all();

        $latestAssessments = Assessment::withoutGlobalScope(TenantScope::class)
            ->whereIn('community_id', $communityIds)
            ->whereIn('status', [AssessmentStatus::Calculated->value, AssessmentStatus::Approved->value])
            ->orderByDesc('id')
            ->get()
            ->unique('community_id')
            ->keyBy('community_id');

        $rows = [];
        /** @var Community $c */
        foreach ($paginator->items() as $c) {
            /** @var Assessment|null $assess */
            $assess = $latestAssessments->get($c->id);
            if (! empty($filters['frd_level']) && ($assess?->frd_level->value ?? 'unassessed') !== $filters['frd_level']) {
                continue;
            }

            $lat = $c->latitude !== null ? (float) $c->latitude : null;
            $lng = $c->longitude !== null ? (float) $c->longitude : null;
            if ($isPartner) {
                $lat = $lat !== null ? round($lat, 2) : null;
                $lng = $lng !== null ? round($lng, 2) : null;
            }

            $rows[] = [
                'id' => $c->id,
                'name' => $c->name,
                'state' => $c->state->name ?? null,
                'lga' => $c->lga->name ?? null,
                'ward' => $c->ward->name ?? null,
                'latitude' => $lat,
                'longitude' => $lng,
                'households' => $assess->households ?? $c->estimated_households,
                'electrification_status' => $c->status,
                'frd_score' => $assess !== null ? (float) $assess->frd_score : null,
                'frd_level' => $assess !== null ? $assess->frd_level->value : 'unassessed',
            ];
        }

        return [
            'data' => $rows,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @throws AuthorizationException
     */
    public function showCommunity(User $user, int $communityId): array
    {
        $isPartner = $this->isPartnerToken($user);
        $isNational = $this->isFederalOrSuperAdmin($user) || $isPartner;

        $community = Community::withoutGlobalScope(TenantScope::class)
            ->with(['state:id,name,code', 'lga:id,name', 'ward:id,name'])
            ->findOrFail($communityId);

        if (! $isNational && $user->tenant_id !== $community->tenant_id) {
            throw new AuthorizationException('You cannot access communities belonging to another tenant.');
        }

        $assessment = Assessment::withoutGlobalScope(TenantScope::class)
            ->where('community_id', $community->id)
            ->whereIn('status', [AssessmentStatus::Calculated->value, AssessmentStatus::Approved->value])
            ->latest('id')
            ->first();

        $recommendation = Recommendation::withoutGlobalScope(TenantScope::class)
            ->with('activeCostEstimate')
            ->where('community_id', $community->id)
            ->whereIn('status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value])
            ->latest('id')
            ->first();

        $lat = $community->latitude !== null ? (float) $community->latitude : null;
        $lng = $community->longitude !== null ? (float) $community->longitude : null;
        if ($isPartner) {
            $lat = $lat !== null ? round($lat, 2) : null;
            $lng = $lng !== null ? round($lng, 2) : null;
        }

        return [
            'id' => $community->id,
            'name' => $community->name,
            'state' => $community->state->name ?? null,
            'lga' => $community->lga->name ?? null,
            'ward' => $community->ward->name ?? null,
            'latitude' => $lat,
            'longitude' => $lng,
            'households' => $assessment->households ?? $community->estimated_households,
            'assessment' => $assessment !== null ? [
                'demand_kw' => (float) $assessment->total_demand_kw,
                'daily_energy_kwh' => (float) $assessment->daily_energy_kwh,
                'frd_score' => (float) $assessment->frd_score,
                'frd_level' => $assessment->frd_level->value,
                'assessed_at' => $assessment->created_at?->toDateString(),
            ] : null,
            'recommendation' => $recommendation !== null ? [
                'solution_type' => $recommendation->solution_type->value,
                'system_size_kw' => $recommendation->system_size_kw !== null ? (float) $recommendation->system_size_kw : null,
                'battery_capacity_kwh' => $recommendation->battery_capacity_kwh !== null ? (float) $recommendation->battery_capacity_kwh : null,
                'feasibility_score' => (float) $recommendation->feasibility_score,
                'confidence_score' => (float) $recommendation->confidence_score,
                'grand_total_ngn' => $recommendation->activeCostEstimate !== null ? (float) $recommendation->activeCostEstimate->grand_total : null,
                'cost_per_household_ngn' => $recommendation->activeCostEstimate !== null ? (float) $recommendation->activeCostEstimate->cost_per_household : null,
            ] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{data: list<array<string, mixed>>, meta: array{current_page: int, per_page: int, total: int}}
     */
    public function listAssessments(User $user, array $filters): array
    {
        $perPage = max(1, min(50, (int) ($filters['per_page'] ?? 20)));
        $isNational = $this->isFederalOrSuperAdmin($user) || $this->isPartnerToken($user);

        $paginator = Assessment::withoutGlobalScope(TenantScope::class)
            ->with('community:id,name')
            ->whereIn('status', [AssessmentStatus::Calculated->value, AssessmentStatus::Approved->value])
            ->when(! $isNational && $user->tenant_id !== null, fn ($q) => $q->where('tenant_id', $user->tenant_id))
            ->when(! empty($filters['community_id']), fn ($q) => $q->where('community_id', (int) $filters['community_id']))
            ->latest('id')
            ->paginate($perPage);

        $rows = [];
        /** @var Assessment $a */
        foreach ($paginator->items() as $a) {
            $rows[] = [
                'id' => $a->id,
                'community_id' => $a->community_id,
                'community' => $a->community->name ?? null,
                'demand_kw' => (float) $a->total_demand_kw,
                'energy_kwh' => (float) $a->daily_energy_kwh,
                'frd_score' => (float) $a->frd_score,
                'frd_level' => $a->frd_level->value,
                'date' => $a->created_at?->toDateString(),
            ];
        }

        return [
            'data' => $rows,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{data: list<array<string, mixed>>, meta: array{current_page: int, per_page: int, total: int}}
     */
    public function listRecommendations(User $user, array $filters): array
    {
        $perPage = max(1, min(50, (int) ($filters['per_page'] ?? 20)));
        $isNational = $this->isFederalOrSuperAdmin($user) || $this->isPartnerToken($user);

        $paginator = Recommendation::withoutGlobalScope(TenantScope::class)
            ->with(['community:id,name', 'activeCostEstimate'])
            ->whereIn('status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value])
            ->when(! $isNational && $user->tenant_id !== null, fn ($q) => $q->where('tenant_id', $user->tenant_id))
            ->when(! empty($filters['community_id']), fn ($q) => $q->where('community_id', (int) $filters['community_id']))
            ->latest('id')
            ->paginate($perPage);

        $rows = [];
        /** @var Recommendation $r */
        foreach ($paginator->items() as $r) {
            $rows[] = [
                'id' => $r->id,
                'community_id' => $r->community_id,
                'community' => $r->community->name ?? null,
                'solution' => $r->solution_type->value,
                'system_size_kw' => $r->system_size_kw !== null ? (float) $r->system_size_kw : null,
                'battery_kwh' => $r->battery_capacity_kwh !== null ? (float) $r->battery_capacity_kwh : null,
                'grand_total' => $r->activeCostEstimate !== null ? (float) $r->activeCostEstimate->grand_total : null,
                'cost_per_household' => $r->activeCostEstimate !== null ? (float) $r->activeCostEstimate->cost_per_household : null,
                'feasibility' => (float) $r->feasibility_score,
                'confidence' => (float) $r->confidence_score,
            ];
        }

        return [
            'data' => $rows,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    /**
     * Returns ranked list from a PUBLISHED run only (draft runs return 403).
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: list<array<string, mixed>>, meta: array{current_page: int, per_page: int, total: int}}
     *
     * @throws AuthorizationException
     */
    public function listPrioritisation(User $user, array $filters): array
    {
        $perPage = max(1, min(50, (int) ($filters['per_page'] ?? 20)));
        $isNational = $this->isFederalOrSuperAdmin($user) || $this->isPartnerToken($user);

        if (! empty($filters['run_id'])) {
            $run = PrioritisationRun::withoutGlobalScope(TenantScope::class)->findOrFail((int) $filters['run_id']);
            if ($run->status !== PrioritisationStatus::Published) {
                throw new AuthorizationException('Only published prioritisation runs are accessible via the API.');
            }
            if (! $isNational && $run->tenant_id !== $user->tenant_id) {
                throw new AuthorizationException('You cannot access prioritisation runs belonging to another tenant.');
            }
            $runId = $run->id;
        } else {
            $latestPublished = PrioritisationRun::withoutGlobalScope(TenantScope::class)
                ->where('status', PrioritisationStatus::Published->value)
                ->when(! $isNational && $user->tenant_id !== null, fn ($q) => $q->where('tenant_id', $user->tenant_id))
                ->latest('id')
                ->first();
            $runId = $latestPublished?->id;
        }

        if ($runId === null) {
            return ['data' => [], 'meta' => ['current_page' => 1, 'per_page' => $perPage, 'total' => 0]];
        }

        $paginator = PrioritisationEntry::query()
            ->with(['community:id,name', 'state:id,name,code', 'lga:id,name'])
            ->where('prioritisation_run_id', $runId)
            ->orderBy('rank')
            ->paginate($perPage);

        $rows = [];
        /** @var PrioritisationEntry $e */
        foreach ($paginator->items() as $e) {
            $rows[] = [
                'rank' => $e->rank,
                'rank_within_state' => $e->rank_within_state,
                'community_id' => $e->community_id,
                'community' => $e->community->name ?? null,
                'state' => $e->state->name ?? null,
                'lga' => $e->lga->name ?? null,
                'households' => $e->households,
                'frd_score' => (float) $e->frd_score,
                'frd_level' => $e->frd_level,
                'demand_kw' => (float) $e->demand_kw,
                'solution_type' => $e->solution_type,
                'grand_total' => (float) $e->grand_total,
                'cost_per_household' => (float) $e->cost_per_household,
                'total_score' => (float) $e->total_score,
            ];
        }

        return [
            'data' => $rows,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    /**
     * @return array{data: list<array<string, mixed>>, meta: array{current_page: int, per_page: int, total: int}}
     */
    public function listStates(): array
    {
        $states = State::query()->orderBy('name')->get(['id', 'name', 'code', 'electrification_rate', 'total_communities_cached']);

        $rows = $states->map(static fn (State $s): array => [
            'id' => $s->id,
            'name' => $s->name,
            'code' => $s->code,
            'electrification_rate' => $s->electrification_rate !== null ? (float) $s->electrification_rate : null,
            'total_communities_cached' => (int) ($s->total_communities_cached ?? 0),
        ])->all();

        return [
            'data' => $rows,
            'meta' => ['current_page' => 1, 'per_page' => count($rows), 'total' => count($rows)],
        ];
    }

    /**
     * Sampled API access logging (10% of successful calls, 100% of errors >= 400).
     */
    public function logApiCall(Request $request, ?User $user, int $status): void
    {
        if ($status < 400 && random_int(1, 10) !== 1) {
            return;
        }

        activity('partner_api')
            ->causedBy($user)
            ->withProperties([
                'tenant_id' => $user?->tenant_id,
                'endpoint' => $request->path(),
                'status' => $status,
            ])
            ->log('Partner API request');
    }
}
