<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\GeoBoundary;
use App\Models\Lga;
use App\Models\PublicReport;
use App\Models\State;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class GisService
{
    public const int MAX_VIEWPORT_MARKERS = 500;

    public function __construct(
        private readonly GeoBoundaryService $geoBoundaryService,
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * Single source of truth for community FRD classification.
     *
     * TODO Step 5: Replace placeholder FRD with real AssessmentService calculation.
     *
     * @return array{level: string, label: string, color: string, ring: string}
     */
    public function getFrdForCommunity(
        int|Community $community,
        ?PublicReport $latestVerifiedReport = null,
        ?FieldVisit $latestVerifiedVisit = null,
        ?bool $hasPendingReport = null,
        bool $preloaded = false,
    ): array {
        $communityModel = $community instanceof Community
            ? $community
            : Community::withoutGlobalScope(TenantScope::class)->findOrFail($community);

        if (! $preloaded) {
            $latestVerifiedVisit = FieldVisit::withoutGlobalScope(TenantScope::class)
                ->where('community_id', $communityModel->id)
                ->where('visit_status', VisitStatus::Verified)
                ->latest('visit_date')
                ->first();

            $latestVerifiedReport = PublicReport::withoutGlobalScope(TenantScope::class)
                ->where('community_id', $communityModel->id)
                ->where('status', ReportStatus::Verified)
                ->latest()
                ->first();

            $hasPendingReport = PublicReport::withoutGlobalScope(TenantScope::class)
                ->where('community_id', $communityModel->id)
                ->where('status', ReportStatus::Pending)
                ->exists();
        }

        if ($latestVerifiedVisit !== null) {
            $hasFacility = (bool) $latestVerifiedVisit->has_school_verified
                || (bool) $latestVerifiedVisit->has_health_centre_verified
                || (bool) $latestVerifiedVisit->has_water_pump_verified;

            $households = $latestVerifiedVisit->households_counted ?? $communityModel->estimated_households ?? 0;

            if ($hasFacility && $households > 200) {
                return [
                    'level' => 'critical',
                    'label' => 'Critical Need',
                    'color' => '#E63946',
                    'ring' => 'verified',
                ];
            }

            return [
                'level' => 'moderate',
                'label' => 'Moderate Need',
                'color' => '#FFC93C',
                'ring' => 'verified',
            ];
        }

        if ($latestVerifiedReport !== null) {
            return [
                'level' => 'high',
                'label' => 'High Need',
                'color' => '#F5A623',
                'ring' => 'verified',
            ];
        }

        if ($hasPendingReport === true) {
            return [
                'level' => 'unverified',
                'label' => 'Unverified',
                'color' => '#94A3B8',
                'ring' => 'dashed',
            ];
        }

        return [
            'level' => 'unassessed',
            'label' => 'Unassessed',
            'color' => '#94A3B8',
            'ring' => 'none',
        ];
    }

    /**
     * Returns all 37 States with aggregated counts + centroids, cached 1h in map_cache.
     *
     * @return array{states: list<array<string, mixed>>}
     */
    public function getNationalView(?User $user = null): array
    {
        $tenantId = $this->tenantContext->id();
        $cacheKey = sprintf('map:national:t%s', $tenantId !== null ? (string) $tenantId : 'all');

        /** @var array{states: list<array<string, mixed>>} $result */
        $result = $this->geoBoundaryService->rememberInMapCache($cacheKey, $tenantId, 60, function () use ($tenantId): array {
            $states = State::query()->orderBy('name')->get();
            $boundaries = GeoBoundary::query()
                ->where('level', 'state')
                ->get()
                ->keyBy('state_id');

            $communityCounts = Community::withoutGlobalScope(TenantScope::class)
                ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
                ->select('state_id', DB::raw('COUNT(*) as total'))
                ->groupBy('state_id')
                ->pluck('total', 'state_id');

            $pendingCounts = PublicReport::withoutGlobalScope(TenantScope::class)
                ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('status', ReportStatus::Pending)
                ->select('state_id', DB::raw('COUNT(*) as total'))
                ->groupBy('state_id')
                ->pluck('total', 'state_id');

            $verifiedReportCounts = PublicReport::withoutGlobalScope(TenantScope::class)
                ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('status', ReportStatus::Verified)
                ->select('state_id', DB::raw('COUNT(*) as total'))
                ->groupBy('state_id')
                ->pluck('total', 'state_id');

            $verifiedVisitCounts = FieldVisit::withoutGlobalScope(TenantScope::class)
                ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('visit_status', VisitStatus::Verified)
                ->select('state_id', DB::raw('COUNT(*) as total'))
                ->groupBy('state_id')
                ->pluck('total', 'state_id');

            $rows = [];
            foreach ($states as $state) {
                $boundary = $boundaries->get($state->id);
                $pending = (int) ($pendingCounts[$state->id] ?? 0);
                $verifiedReports = (int) ($verifiedReportCounts[$state->id] ?? 0);
                $verifiedVisits = (int) ($verifiedVisitCounts[$state->id] ?? 0);

                $rows[] = [
                    'id' => $state->id,
                    'name' => $state->name,
                    'code' => $state->code,
                    'zone' => $state->zone,
                    'centroid_lat' => $boundary !== null ? (float) $boundary->centroid_lat : 9.08,
                    'centroid_lng' => $boundary !== null ? (float) $boundary->centroid_lng : 8.68,
                    'total_communities' => (int) ($communityCounts[$state->id] ?? 0),
                    'pending' => $pending,
                    'verified' => $verifiedReports + $verifiedVisits,
                    'verified_reports' => $verifiedReports,
                    'verified_visits' => $verifiedVisits,
                    'frd_counts' => [
                        'critical' => 0,
                        'high' => $verifiedReports,
                        'moderate' => $verifiedVisits,
                        'low' => 0,
                    ],
                ];
            }

            return ['states' => $rows];
        });

        return $result;
    }

    /**
     * Returns LGAs in a State with aggregates, centroids, bbox, and GeoJSON.
     *
     * @return array<string, mixed>
     */
    public function getStateView(int $stateId, ?User $user = null): array
    {
        $state = State::query()->findOrFail($stateId);
        $assignedLgas = $this->restrictedLgaIds($user);

        $lgas = Lga::query()
            ->where('state_id', $state->id)
            ->when($assignedLgas !== null, fn (Builder $q) => $q->whereIn('id', $assignedLgas))
            ->withCount('communities')
            ->orderBy('name')
            ->get();

        $boundaries = GeoBoundary::query()
            ->where('level', 'lga')
            ->where('state_id', $state->id)
            ->get()
            ->keyBy('lga_id');

        $lgaData = [];
        foreach ($lgas as $lga) {
            $b = $boundaries->get($lga->id);
            $lgaData[] = [
                'id' => $lga->id,
                'name' => $lga->name,
                'centroid' => [
                    'lat' => $b !== null ? (float) $b->centroid_lat : 9.08,
                    'lng' => $b !== null ? (float) $b->centroid_lng : 8.68,
                ],
                'bbox' => $b !== null ? [
                    'north' => (float) $b->bbox_north,
                    'south' => (float) $b->bbox_south,
                    'east' => (float) $b->bbox_east,
                    'west' => (float) $b->bbox_west,
                ] : null,
                'aggregates' => [
                    'communities' => (int) $lga->communities_count,
                ],
            ];
        }

        return [
            'state' => [
                'id' => $state->id,
                'name' => $state->name,
                'code' => $state->code,
            ],
            'lgas' => $lgaData,
            'geojson' => $this->geoBoundaryService->getLgaBoundaries($state->id),
        ];
    }

    /**
     * Returns Wards and community counts for a single LGA.
     *
     * @return array<string, mixed>
     *
     * @throws AuthorizationException
     */
    public function getLgaView(int $lgaId, ?User $user = null): array
    {
        $assignedLgas = $this->restrictedLgaIds($user);
        if ($assignedLgas !== null && ! in_array($lgaId, $assignedLgas, true)) {
            throw new AuthorizationException('You are not authorized to view this LGA on the map.');
        }

        $lga = Lga::query()->findOrFail($lgaId);
        $wards = Ward::query()
            ->where('lga_id', $lga->id)
            ->withCount('communities')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return [
            'lga' => [
                'id' => $lga->id,
                'name' => $lga->name,
                'state_id' => $lga->state_id,
            ],
            'wards' => $wards,
            'communities_count' => Community::query()->where('lga_id', $lga->id)->count(),
            'geojson' => $this->geoBoundaryService->getBoundary('lga', $lga->id),
        ];
    }

    /**
     * Returns up to 500 communities within viewport bounds with preloaded FRD (no N+1).
     *
     * @param  array<string, mixed>  $filters
     * @return array{communities: list<array<string, mixed>>, total_in_bounds: int}
     */
    public function getCommunitiesInBounds(
        float $north,
        float $south,
        float $east,
        float $west,
        array $filters = [],
        ?User $user = null,
    ): array {
        // Bounds completely outside Nigeria -> empty
        if (
            $north < PublicReportingService::NIGERIA_MIN_LAT
            || $south > PublicReportingService::NIGERIA_MAX_LAT
            || $east < PublicReportingService::NIGERIA_MIN_LNG
            || $west > PublicReportingService::NIGERIA_MAX_LNG
        ) {
            return ['communities' => [], 'total_in_bounds' => 0];
        }

        $limit = isset($filters['limit']) ? min(self::MAX_VIEWPORT_MARKERS, max(1, (int) $filters['limit'])) : self::MAX_VIEWPORT_MARKERS;
        $assignedLgas = $this->restrictedLgaIds($user);

        if ($assignedLgas === []) {
            return ['communities' => [], 'total_in_bounds' => 0];
        }

        $query = Community::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [$south, $north])
            ->whereBetween('longitude', [$west, $east]);

        if ($assignedLgas !== null) {
            $query->whereIn('lga_id', $assignedLgas);
        }

        if (! empty($filters['state_id'])) {
            $query->where('state_id', (int) $filters['state_id']);
        }

        if (! empty($filters['lga_id'])) {
            $requestedLga = (int) $filters['lga_id'];
            if ($assignedLgas !== null && ! in_array($requestedLga, $assignedLgas, true)) {
                return ['communities' => [], 'total_in_bounds' => 0];
            }
            $query->where('lga_id', $requestedLga);
        }

        if (! empty($filters['ward_id'])) {
            $query->where('ward_id', (int) $filters['ward_id']);
        }

        if (! empty($filters['search']) && mb_strlen(trim((string) $filters['search'])) >= 3) {
            $term = trim((string) $filters['search']);
            $query->where('name', 'like', "%{$term}%");
        }

        if (! empty($filters['source']) && $filters['source'] !== 'all') {
            $src = (string) $filters['source'];
            $query->whereExists(function ($sub) use ($src): void {
                $sub->select(DB::raw(1))
                    ->from('public_reports')
                    ->whereColumn('public_reports.community_id', 'communities.id')
                    ->where('public_reports.source', $src);
            });
        }

        if (! empty($filters['date_from']) || ! empty($filters['date_to'])) {
            $from = ! empty($filters['date_from']) ? (string) $filters['date_from'] : null;
            $to = ! empty($filters['date_to']) ? (string) $filters['date_to'] : null;
            $query->where(function (Builder $sub) use ($from, $to): void {
                $sub->whereExists(function ($r) use ($from, $to): void {
                    $r->select(DB::raw(1))
                        ->from('public_reports')
                        ->whereColumn('public_reports.community_id', 'communities.id')
                        ->when($from, fn ($q) => $q->whereDate('public_reports.created_at', '>=', $from))
                        ->when($to, fn ($q) => $q->whereDate('public_reports.created_at', '<=', $to));
                })->orWhereExists(function ($v) use ($from, $to): void {
                    $v->select(DB::raw(1))
                        ->from('field_visits')
                        ->whereColumn('field_visits.community_id', 'communities.id')
                        ->when($from, fn ($q) => $q->whereDate('field_visits.visit_date', '>=', $from))
                        ->when($to, fn ($q) => $q->whereDate('field_visits.visit_date', '<=', $to));
                });
            });
        }

        $totalInBounds = (clone $query)->count();
        $communities = $query->orderBy('id')->limit($limit)->get([
            'id', 'tenant_id', 'state_id', 'lga_id', 'ward_id', 'name', 'latitude', 'longitude', 'estimated_households',
        ]);

        if ($communities->isEmpty()) {
            return ['communities' => [], 'total_in_bounds' => 0];
        }

        $communityIds = $communities->pluck('id')->all();

        // Batch-load latest reports & verified visits in 2 queries total (zero N+1)
        $reportsByCommunity = PublicReport::query()
            ->whereIn('community_id', $communityIds)
            ->orderByDesc('created_at')
            ->get(['id', 'community_id', 'status', 'source', 'created_at'])
            ->groupBy('community_id');

        $visitsByCommunity = FieldVisit::query()
            ->whereIn('community_id', $communityIds)
            ->where('visit_status', VisitStatus::Verified)
            ->orderByDesc('visit_date')
            ->get(['id', 'community_id', 'visit_status', 'households_counted', 'has_school_verified', 'has_health_centre_verified', 'has_water_pump_verified', 'visit_date'])
            ->groupBy('community_id');

        $statusFilter = ! empty($filters['status']) && $filters['status'] !== 'all' ? (string) $filters['status'] : null;
        $frdFilter = ! empty($filters['frd']) && $filters['frd'] !== 'all' ? (string) $filters['frd'] : null;

        $markers = [];
        foreach ($communities as $community) {
            $commReports = $reportsByCommunity->get($community->id, collect());
            /** @var PublicReport|null $verifiedReport */
            $verifiedReport = $commReports->first(fn (PublicReport $r): bool => $r->status === ReportStatus::Verified);
            $hasPending = $commReports->contains(fn (PublicReport $r): bool => $r->status === ReportStatus::Pending);
            $hasRejected = $commReports->contains(fn (PublicReport $r): bool => $r->status === ReportStatus::Rejected);

            /** @var FieldVisit|null $verifiedVisit */
            $verifiedVisit = $visitsByCommunity->get($community->id, collect())->first();

            $frd = $this->getFrdForCommunity(
                $community,
                $verifiedReport,
                $verifiedVisit,
                $hasPending,
                preloaded: true,
            );

            $derivedStatus = match (true) {
                $verifiedVisit !== null || $verifiedReport !== null => 'verified',
                $hasPending => 'pending',
                $hasRejected => 'rejected',
                default => 'unassessed',
            };

            if ($statusFilter !== null && $derivedStatus !== $statusFilter) {
                continue;
            }

            if ($frdFilter !== null && $frd['level'] !== $frdFilter) {
                continue;
            }

            $markers[] = [
                'id' => $community->id,
                'name' => $community->name,
                'lat' => (float) $community->latitude,
                'lng' => (float) $community->longitude,
                'frd_level' => $frd['level'],
                'frd_label' => $frd['label'],
                'frd_color' => $frd['color'],
                'ring' => $frd['ring'],
                'status' => $derivedStatus,
                'households' => $verifiedVisit->households_counted ?? $community->estimated_households ?? 0,
                'has_verified_report' => $verifiedReport !== null,
                'has_verified_visit' => $verifiedVisit !== null,
            ];
        }

        return [
            'communities' => $markers,
            'total_in_bounds' => $statusFilter !== null || $frdFilter !== null ? count($markers) : $totalInBounds,
        ];
    }

    /**
     * Returns full community detail for map side panel / popup.
     *
     * @return array<string, mixed>
     *
     * @throws AuthorizationException
     */
    public function getCommunityMapDetail(int $communityId, ?User $user = null): array
    {
        $community = Community::query()
            ->with(['state:id,name,code', 'lga:id,name', 'ward:id,name'])
            ->findOrFail($communityId);

        $assignedLgas = $this->restrictedLgaIds($user);
        if ($assignedLgas !== null && ! in_array($community->lga_id, $assignedLgas, true)) {
            throw new AuthorizationException('You are not authorized to access this community.');
        }

        $latestVerifiedReport = PublicReport::query()
            ->where('community_id', $community->id)
            ->where('status', ReportStatus::Verified)
            ->latest()
            ->first();

        $latestPendingReport = PublicReport::query()
            ->where('community_id', $community->id)
            ->where('status', ReportStatus::Pending)
            ->latest()
            ->first();

        $latestVerifiedVisit = FieldVisit::query()
            ->with('collector:id,name')
            ->where('community_id', $community->id)
            ->where('visit_status', VisitStatus::Verified)
            ->latest('visit_date')
            ->first();

        $frd = $this->getFrdForCommunity(
            $community,
            $latestVerifiedReport,
            $latestVerifiedVisit,
            $latestPendingReport !== null,
            preloaded: true,
        );

        $photos = [];
        if ($latestVerifiedReport?->photo_path !== null) {
            $photos[] = $latestVerifiedReport->photo_path;
        }
        if (is_array($latestVerifiedVisit?->evidence_photos)) {
            foreach ($latestVerifiedVisit->evidence_photos as $p) {
                $photos[] = $p;
            }
        }

        return [
            'id' => $community->id,
            'name' => $community->name,
            'state' => $community->state->name ?? null,
            'lga' => $community->lga->name ?? null,
            'ward' => $community->ward->name ?? null,
            'lat' => $community->latitude !== null ? (float) $community->latitude : null,
            'lng' => $community->longitude !== null ? (float) $community->longitude : null,
            'households' => $latestVerifiedVisit->households_counted ?? $community->estimated_households ?? 0,
            'frd' => $frd,
            'status' => $latestVerifiedVisit !== null || $latestVerifiedReport !== null
                ? 'verified'
                : ($latestPendingReport !== null ? 'pending' : 'unassessed'),
            'facilities' => [
                'school' => (bool) ($latestVerifiedVisit->has_school_verified ?? $latestVerifiedReport->has_school ?? false),
                'health_centre' => (bool) ($latestVerifiedVisit->has_health_centre_verified ?? $latestVerifiedReport->has_health_centre ?? false),
                'water_pump' => (bool) ($latestVerifiedVisit->has_water_pump_verified ?? $latestVerifiedReport->has_water_pump ?? false),
                'market' => (bool) ($latestVerifiedVisit->has_market_verified ?? $latestVerifiedReport->has_market ?? false),
            ],
            'latest_verified_report' => $latestVerifiedReport !== null ? [
                'id' => $latestVerifiedReport->id,
                'tracking_code' => $latestVerifiedReport->tracking_code,
                'date' => $latestVerifiedReport->created_at?->format('Y-m-d'),
                'reporter_type' => $latestVerifiedReport->reporter_type->label(),
                'challenge' => $latestVerifiedReport->main_challenge,
            ] : null,
            'latest_verified_visit' => $latestVerifiedVisit !== null ? [
                'id' => $latestVerifiedVisit->id,
                'date' => $latestVerifiedVisit->visit_date->format('Y-m-d'),
                'collector' => $latestVerifiedVisit->collector->name ?? 'Field Collector',
                'grid_distance_km' => $latestVerifiedVisit->grid_distance_km !== null ? (float) $latestVerifiedVisit->grid_distance_km : null,
                'settlement_density' => $latestVerifiedVisit->settlement_density->label(),
            ] : null,
            'photos' => array_values(array_unique($photos)),
        ];
    }

    /**
     * Summary stats for the MapPage top stat bar.
     *
     * @param  array<string, mixed>  $filters
     * @return array{total_communities: int, pending: int, verified: int, critical: int}
     */
    public function summaryStats(array $filters = [], ?User $user = null): array
    {
        $assignedLgas = $this->restrictedLgaIds($user);

        if ($assignedLgas === []) {
            return ['total_communities' => 0, 'pending' => 0, 'verified' => 0, 'critical' => 0];
        }

        $commQuery = Community::query()
            ->when($assignedLgas !== null, fn (Builder $q) => $q->whereIn('lga_id', $assignedLgas))
            ->when(! empty($filters['state_id']), fn (Builder $q) => $q->where('state_id', (int) $filters['state_id']))
            ->when(! empty($filters['lga_id']), fn (Builder $q) => $q->where('lga_id', (int) $filters['lga_id']))
            ->when(! empty($filters['ward_id']), fn (Builder $q) => $q->where('ward_id', (int) $filters['ward_id']));

        $reportQuery = PublicReport::query()
            ->when($assignedLgas !== null, fn (Builder $q) => $q->whereIn('lga_id', $assignedLgas))
            ->when(! empty($filters['state_id']), fn (Builder $q) => $q->where('state_id', (int) $filters['state_id']))
            ->when(! empty($filters['lga_id']), fn (Builder $q) => $q->where('lga_id', (int) $filters['lga_id']))
            ->when(! empty($filters['ward_id']), fn (Builder $q) => $q->where('ward_id', (int) $filters['ward_id']));

        $criticalVisits = FieldVisit::query()
            ->when($assignedLgas !== null, fn (Builder $q) => $q->whereIn('lga_id', $assignedLgas))
            ->when(! empty($filters['state_id']), fn (Builder $q) => $q->where('state_id', (int) $filters['state_id']))
            ->when(! empty($filters['lga_id']), fn (Builder $q) => $q->where('lga_id', (int) $filters['lga_id']))
            ->where('visit_status', VisitStatus::Verified)
            ->where('households_counted', '>', 200)
            ->where(function (Builder $q): void {
                $q->where('has_school_verified', true)
                    ->orWhere('has_health_centre_verified', true)
                    ->orWhere('has_water_pump_verified', true);
            })
            ->distinct('community_id')
            ->count('community_id');

        return [
            'total_communities' => (clone $commQuery)->count(),
            'pending' => (clone $reportQuery)->where('status', ReportStatus::Pending)->count(),
            'verified' => (clone $reportQuery)->where('status', ReportStatus::Verified)->count(),
            'critical' => $criticalVisits,
        ];
    }

    public function clearCacheForTenant(?int $tenantId = null): void
    {
        $this->geoBoundaryService->clearCacheForTenant($tenantId);
    }

    /**
     * Returns null when user has full tenant/national visibility, or a list of allowed LGA IDs for LGA Officer / Field Collector.
     *
     * @return list<int>|null
     */
    private function restrictedLgaIds(?User $user): ?array
    {
        if ($user === null || $user->isSuperAdmin()) {
            return null;
        }

        if (
            $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst)
            || $user->hasRoleInTenant(UserRole::StakeholderViewer)
        ) {
            return null;
        }

        if ($user->hasRoleInTenant(UserRole::LgaOfficer) || $user->hasRoleInTenant(UserRole::FieldCollector)) {
            return $user->effectiveLgaIds();
        }

        return [];
    }
}
