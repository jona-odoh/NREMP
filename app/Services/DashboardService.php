<?php

namespace App\Services;

use App\Enums\AssessmentStatus;
use App\Enums\RecommendationStatus;
use App\Enums\ReportStatus;
use App\Enums\VisitStatus;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\DashboardCache;
use App\Models\FieldDraft;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\PrioritisationEntry;
use App\Models\PrioritisationRun;
use App\Models\PublicReport;
use App\Models\Recommendation;
use App\Models\State;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class DashboardService
{
    /**
     * Federal National Dashboard aggregates (cached 1h in dashboard_cache).
     * Strictly uses aggregate queries (zero N+1, <20 queries even on cache miss).
     *
     * @return array<string, mixed>
     */
    public function getFederalDashboard(string $period = 'all', bool $bypassCache = false): array
    {
        $cacheKey = "federal:dashboard:{$period}";

        if (! $bypassCache) {
            $cached = $this->getCached($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }

        $since = $this->periodStart($period);

        // 1. Communities count by state
        $commByState = Community::withoutGlobalScope(TenantScope::class)
            ->selectRaw('state_id, COUNT(*) as total')
            ->groupBy('state_id')
            ->pluck('total', 'state_id');

        // 2. Reports counts by state (with period filter)
        $reportQuery = PublicReport::withoutGlobalScope(TenantScope::class);
        if ($since !== null) {
            $reportQuery->where('created_at', '>=', $since);
        }
        $reportsByState = $reportQuery
            ->selectRaw("state_id, COUNT(*) as total, SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_cnt, SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) as verified_cnt")
            ->groupBy('state_id')
            ->get()
            ->keyBy('state_id');

        // 3. Active Assessments by state (with period filter)
        $assessQuery = Assessment::withoutGlobalScope(TenantScope::class)
            ->whereIn('status', [AssessmentStatus::Calculated->value, AssessmentStatus::Approved->value]);
        if ($since !== null) {
            $assessQuery->where('created_at', '>=', $since);
        }
        $assessByState = $assessQuery
            ->selectRaw('state_id, COUNT(DISTINCT community_id) as assessed_cnt, AVG(frd_score) as avg_frd, SUM(total_demand_kw) as sum_demand_kw')
            ->groupBy('state_id')
            ->get()
            ->keyBy('state_id');

        // 4. Latest active CostEstimates by state (joined via recommendations)
        $capexQuery = DB::table('cost_estimates as ce')
            ->join('recommendations as r', 'r.id', '=', 'ce.recommendation_id')
            ->whereIn('ce.status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value])
            ->whereIn('r.status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value]);
        if ($since !== null) {
            $capexQuery->where('ce.created_at', '>=', $since);
        }
        $capexByState = $capexQuery
            ->selectRaw('r.state_id, SUM(ce.grand_total) as sum_capex, AVG(ce.cost_per_household) as avg_cost_hh')
            ->groupBy('r.state_id')
            ->get()
            ->keyBy('state_id');

        // 5. All States
        $states = State::query()->orderBy('name')->get(['id', 'name', 'code', 'electrification_rate']);

        $totalCommunities = 0;
        $totalAssessed = 0;
        $totalReports = 0;
        $pendingReports = 0;
        $verifiedReports = 0;
        $totalDemandKw = 0.0;
        $totalCapex = 0.0;
        $stateRanking = [];

        foreach ($states as $state) {
            $cCount = (int) ($commByState[$state->id] ?? 0);
            $rRow = $reportsByState->get($state->id);
            $aRow = $assessByState->get($state->id);
            $kRow = $capexByState->get($state->id);

            $rTotal = (int) ($rRow->total ?? 0);
            $rPending = (int) ($rRow->pending_cnt ?? 0);
            $rVerified = (int) ($rRow->verified_cnt ?? 0);
            $aCount = (int) ($aRow->assessed_cnt ?? 0);
            $avgFrd = round((float) ($aRow->avg_frd ?? 0), 1);
            $demand = round((float) ($aRow->sum_demand_kw ?? 0), 1);
            $capex = round((float) ($kRow->sum_capex ?? 0), 2);
            $assessedPct = $cCount > 0 ? round(($aCount / $cCount) * 100, 1) : 0.0;

            $totalCommunities += $cCount;
            $totalAssessed += $aCount;
            $totalReports += $rTotal;
            $pendingReports += $rPending;
            $verifiedReports += $rVerified;
            $totalDemandKw += $demand;
            $totalCapex += $capex;

            $stateRanking[] = [
                'state_id' => $state->id,
                'name' => $state->name,
                'code' => $state->code,
                'communities' => $cCount,
                'assessed' => $aCount,
                'assessed_pct' => $assessedPct,
                'avg_frd' => $avgFrd,
                'total_demand_kw' => $demand,
                'total_capex' => $capex,
                'funding_gap' => $capex,
                'pending_reports' => $rPending,
                'verified_reports' => $rVerified,
            ];
        }

        usort($stateRanking, static fn (array $a, array $b): int => [$b['avg_frd'], $b['total_capex'], $b['communities']]
            <=> [$a['avg_frd'], $a['total_capex'], $a['communities']]);

        // 6. Top 100 Priority Communities Nationally (from latest national run or top entries)
        $latestNationalRun = PrioritisationRun::withoutGlobalScope(TenantScope::class)
            ->where('scope', 'national')
            ->latest('id')
            ->first(['id', 'name']);

        $top100Query = PrioritisationEntry::query()
            ->with(['community:id,name', 'state:id,name,code', 'lga:id,name'])
            ->orderByDesc('total_score')
            ->limit(100);
        if ($latestNationalRun !== null) {
            $top100Query->where('prioritisation_run_id', $latestNationalRun->id);
        }

        $top100 = $top100Query->get()->map(static fn (PrioritisationEntry $e): array => [
            'rank' => $e->rank,
            'run_id' => $e->prioritisation_run_id,
            'community_id' => $e->community_id,
            'community' => $e->community->name ?? 'Unknown',
            'state' => $e->state->name ?? 'N/A',
            'lga' => $e->lga->name ?? 'N/A',
            'frd_level' => $e->frd_level,
            'frd_score' => (float) $e->frd_score,
            'demand_kw' => (float) $e->demand_kw,
            'solution_type' => $e->solution_type,
            'grand_total' => (float) $e->grand_total,
            'total_score' => (float) $e->total_score,
        ])->all();

        // 7. Monthly trend (last 12 months) using 3 single-pass queries
        $trends = $this->buildMonthlyTrends();

        // 8. Recent Activity (last 10)
        $recentActivity = $this->recentActivity(null, 10);

        $payload = [
            'period' => $period,
            'kpis' => [
                'total_communities' => $totalCommunities,
                'communities_assessed' => $totalAssessed,
                'reports_received' => $totalReports,
                'reports_pending' => $pendingReports,
                'reports_verified' => $verifiedReports,
                'total_demand_kw' => round($totalDemandKw, 1),
                'total_capex' => round($totalCapex, 2),
            ],
            'state_ranking' => $stateRanking,
            'top_100' => $top100,
            'trends' => $trends,
            'recent_activity' => $recentActivity,
        ];

        $this->putCache($cacheKey, null, 'federal', null, $payload, now()->addHour());

        return $payload;
    }

    /**
     * State Dashboard aggregates (cached 30min in dashboard_cache).
     *
     * @return array<string, mixed>
     */
    public function getStateDashboard(int $stateId, string $period = 'all', bool $bypassCache = false): array
    {
        $cacheKey = "state:{$stateId}:dashboard:{$period}";

        if (! $bypassCache) {
            $cached = $this->getCached($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }

        $since = $this->periodStart($period);
        $state = State::query()->findOrFail($stateId);

        $commByLga = Community::withoutGlobalScope(TenantScope::class)
            ->where('state_id', $stateId)
            ->selectRaw('lga_id, COUNT(*) as total')
            ->groupBy('lga_id')
            ->pluck('total', 'lga_id');

        $reportQuery = PublicReport::withoutGlobalScope(TenantScope::class)->where('state_id', $stateId);
        if ($since !== null) {
            $reportQuery->where('created_at', '>=', $since);
        }
        $reportsByLga = $reportQuery
            ->selectRaw("lga_id, COUNT(*) as total, SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_cnt, SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) as verified_cnt")
            ->groupBy('lga_id')
            ->get()
            ->keyBy('lga_id');

        $assessQuery = Assessment::withoutGlobalScope(TenantScope::class)
            ->where('state_id', $stateId)
            ->whereIn('status', [AssessmentStatus::Calculated->value, AssessmentStatus::Approved->value]);
        if ($since !== null) {
            $assessQuery->where('created_at', '>=', $since);
        }
        $assessByLga = (clone $assessQuery)
            ->selectRaw('lga_id, COUNT(DISTINCT community_id) as assessed_cnt, AVG(frd_score) as avg_frd, SUM(total_demand_kw) as sum_demand_kw')
            ->groupBy('lga_id')
            ->get()
            ->keyBy('lga_id');

        $frdCounts = (clone $assessQuery)
            ->selectRaw('frd_level, COUNT(*) as cnt')
            ->groupBy('frd_level')
            ->pluck('cnt', 'frd_level')
            ->all();

        $capexQuery = DB::table('cost_estimates as ce')
            ->join('recommendations as r', 'r.id', '=', 'ce.recommendation_id')
            ->where('r.state_id', $stateId)
            ->whereIn('ce.status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value])
            ->whereIn('r.status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value]);
        if ($since !== null) {
            $capexQuery->where('ce.created_at', '>=', $since);
        }

        $capexByLga = (clone $capexQuery)
            ->selectRaw('r.lga_id, SUM(ce.grand_total) as sum_capex')
            ->groupBy('r.lga_id')
            ->pluck('sum_capex', 'r.lga_id');

        $bySolution = (clone $capexQuery)
            ->selectRaw('r.solution_type, COUNT(*) as cnt, SUM(ce.grand_total) as sum_capex')
            ->groupBy('r.solution_type')
            ->get()
            ->map(static fn (object $row): array => [
                'solution_type' => (string) $row->solution_type,
                'label' => ucwords(str_replace('_', ' ', (string) $row->solution_type)),
                'count' => (int) $row->cnt,
                'capex' => round((float) $row->sum_capex, 2),
            ])
            ->all();

        $lgas = Lga::withoutGlobalScope(TenantScope::class)
            ->where('state_id', $stateId)
            ->orderBy('name')
            ->get(['id', 'name', 'tenant_id']);

        $totalCommunities = 0;
        $totalAssessed = 0;
        $pendingReports = 0;
        $verifiedReports = 0;
        $totalDemandKw = 0.0;
        $totalCapex = 0.0;
        $lgaBreakdown = [];
        $tenantId = $lgas->first()?->tenant_id;

        foreach ($lgas as $lga) {
            $cCount = (int) ($commByLga[$lga->id] ?? 0);
            $rRow = $reportsByLga->get($lga->id);
            $aRow = $assessByLga->get($lga->id);
            $capex = round((float) ($capexByLga[$lga->id] ?? 0), 2);

            $rPending = (int) ($rRow->pending_cnt ?? 0);
            $rVerified = (int) ($rRow->verified_cnt ?? 0);
            $aCount = (int) ($aRow->assessed_cnt ?? 0);
            $avgFrd = round((float) ($aRow->avg_frd ?? 0), 1);
            $demand = round((float) ($aRow->sum_demand_kw ?? 0), 1);

            $totalCommunities += $cCount;
            $totalAssessed += $aCount;
            $pendingReports += $rPending;
            $verifiedReports += $rVerified;
            $totalDemandKw += $demand;
            $totalCapex += $capex;

            $lgaBreakdown[] = [
                'lga_id' => $lga->id,
                'name' => $lga->name,
                'communities' => $cCount,
                'assessed' => $aCount,
                'pending' => $rPending,
                'verified' => $rVerified,
                'avg_frd' => $avgFrd,
                'capex' => $capex,
            ];
        }

        $unassessed = max(0, $totalCommunities - $totalAssessed);
        $frdDistribution = [
            'critical' => (int) ($frdCounts['critical'] ?? 0),
            'high' => (int) ($frdCounts['high'] ?? 0),
            'moderate' => (int) ($frdCounts['moderate'] ?? 0),
            'low' => (int) ($frdCounts['low'] ?? 0),
            'unassessed' => $unassessed,
        ];

        $latestStateRun = PrioritisationRun::withoutGlobalScope(TenantScope::class)
            ->where('state_id', $stateId)
            ->latest('id')
            ->first(['id']);

        $top20 = PrioritisationEntry::query()
            ->with(['community:id,name', 'lga:id,name'])
            ->where('state_id', $stateId)
            ->when($latestStateRun !== null, fn ($q) => $q->where('prioritisation_run_id', $latestStateRun->id))
            ->orderByDesc('total_score')
            ->limit(20)
            ->get()
            ->map(static fn (PrioritisationEntry $e): array => [
                'rank' => $e->rank,
                'community' => $e->community->name ?? 'Unknown',
                'lga' => $e->lga->name ?? 'N/A',
                'frd_level' => $e->frd_level,
                'frd_score' => (float) $e->frd_score,
                'demand_kw' => (float) $e->demand_kw,
                'solution_type' => $e->solution_type,
                'grand_total' => (float) $e->grand_total,
            ])
            ->all();

        $payload = [
            'state' => ['id' => $state->id, 'name' => $state->name, 'code' => $state->code],
            'period' => $period,
            'kpis' => [
                'communities' => $totalCommunities,
                'assessed' => $totalAssessed,
                'pending_reports' => $pendingReports,
                'verified_reports' => $verifiedReports,
                'total_demand_kw' => round($totalDemandKw, 1),
                'total_capex' => round($totalCapex, 2),
            ],
            'lga_breakdown' => $lgaBreakdown,
            'frd_distribution' => $frdDistribution,
            'by_solution' => $bySolution,
            'top_20' => $top20,
            'recent_activity' => $this->recentActivity($tenantId, 10),
        ];

        $this->putCache($cacheKey, $tenantId, 'state', $stateId, $payload, now()->addMinutes(30));

        return $payload;
    }

    /**
     * LGA Dashboard aggregates (cached 30min in dashboard_cache).
     *
     * @return array<string, mixed>
     */
    public function getLgaDashboard(int $lgaId, string $period = 'all', bool $bypassCache = false): array
    {
        $cacheKey = "lga:{$lgaId}:dashboard:{$period}";

        if (! $bypassCache) {
            $cached = $this->getCached($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }

        $since = $this->periodStart($period);
        $lga = Lga::withoutGlobalScope(TenantScope::class)->with('state:id,name,code')->findOrFail($lgaId);

        $commByWard = Community::withoutGlobalScope(TenantScope::class)
            ->where('lga_id', $lgaId)
            ->selectRaw('ward_id, COUNT(*) as total')
            ->groupBy('ward_id')
            ->pluck('total', 'ward_id');

        $reportQuery = PublicReport::withoutGlobalScope(TenantScope::class)->where('lga_id', $lgaId);
        if ($since !== null) {
            $reportQuery->where('created_at', '>=', $since);
        }
        $reportsByWard = (clone $reportQuery)
            ->selectRaw("ward_id, COUNT(*) as total, SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_cnt, SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) as verified_cnt")
            ->groupBy('ward_id')
            ->get()
            ->keyBy('ward_id');

        $assessQuery = Assessment::withoutGlobalScope(TenantScope::class)
            ->where('lga_id', $lgaId)
            ->whereIn('status', [AssessmentStatus::Calculated->value, AssessmentStatus::Approved->value]);
        if ($since !== null) {
            $assessQuery->where('created_at', '>=', $since);
        }
        $assessByWard = $assessQuery
            ->selectRaw('ward_id, COUNT(DISTINCT community_id) as assessed_cnt, AVG(frd_score) as avg_frd, SUM(total_demand_kw) as sum_demand_kw')
            ->groupBy('ward_id')
            ->get()
            ->keyBy('ward_id');

        $wards = Ward::withoutGlobalScope(TenantScope::class)
            ->where('lga_id', $lgaId)
            ->orderBy('name')
            ->get(['id', 'name']);

        $totalCommunities = 0;
        $totalAssessed = 0;
        $pendingReports = 0;
        $verifiedReports = 0;
        $totalDemandKw = 0.0;
        $wardBreakdown = [];

        foreach ($wards as $ward) {
            $cCount = (int) ($commByWard[$ward->id] ?? 0);
            $rRow = $reportsByWard->get($ward->id);
            $aRow = $assessByWard->get($ward->id);

            $rPending = (int) ($rRow->pending_cnt ?? 0);
            $rVerified = (int) ($rRow->verified_cnt ?? 0);
            $aCount = (int) ($aRow->assessed_cnt ?? 0);
            $avgFrd = round((float) ($aRow->avg_frd ?? 0), 1);
            $demand = round((float) ($aRow->sum_demand_kw ?? 0), 1);

            $totalCommunities += $cCount;
            $totalAssessed += $aCount;
            $pendingReports += $rPending;
            $verifiedReports += $rVerified;
            $totalDemandKw += $demand;

            $wardBreakdown[] = [
                'ward_id' => $ward->id,
                'name' => $ward->name,
                'communities' => $cCount,
                'assessed' => $aCount,
                'pending' => $rPending,
                'verified' => $rVerified,
                'avg_frd' => $avgFrd,
            ];
        }

        $pendingQueue = PublicReport::withoutGlobalScope(TenantScope::class)
            ->with('community:id,name')
            ->where('lga_id', $lgaId)
            ->where('status', ReportStatus::Pending->value)
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(static fn (PublicReport $r): array => [
                'id' => $r->id,
                'tracking_code' => $r->tracking_code,
                'community' => $r->community->name ?? $r->community_name ?? 'Unspecified',
                'created_at' => $r->created_at?->format('Y-m-d') ?? '',
            ])
            ->all();

        $recentReports = (clone $reportQuery)
            ->with('community:id,name')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(static fn (PublicReport $r): array => [
                'id' => $r->id,
                'tracking_code' => $r->tracking_code,
                'community' => $r->community->name ?? $r->community_name ?? 'Unspecified',
                'status' => $r->status->value,
                'created_at' => $r->created_at?->format('Y-m-d') ?? '',
            ])
            ->all();

        $top10 = PrioritisationEntry::query()
            ->with('community:id,name')
            ->where('lga_id', $lgaId)
            ->orderByDesc('total_score')
            ->limit(10)
            ->get()
            ->map(static fn (PrioritisationEntry $e): array => [
                'rank' => $e->rank,
                'community' => $e->community->name ?? 'Unknown',
                'frd_level' => $e->frd_level,
                'frd_score' => (float) $e->frd_score,
                'demand_kw' => (float) $e->demand_kw,
                'solution_type' => $e->solution_type,
                'grand_total' => (float) $e->grand_total,
            ])
            ->all();

        $payload = [
            'lga' => [
                'id' => $lga->id,
                'name' => $lga->name,
                'state_id' => $lga->state_id,
                'state_name' => $lga->state->name ?? 'N/A',
            ],
            'period' => $period,
            'kpis' => [
                'communities' => $totalCommunities,
                'assessed' => $totalAssessed,
                'pending_reports' => $pendingReports,
                'verified_reports' => $verifiedReports,
                'total_demand_kw' => round($totalDemandKw, 1),
            ],
            'ward_breakdown' => $wardBreakdown,
            'pending_queue' => $pendingQueue,
            'recent_reports' => $recentReports,
            'top_10' => $top10,
        ];

        $this->putCache($cacheKey, $lga->tenant_id, 'lga', $lgaId, $payload, now()->addMinutes(30));

        return $payload;
    }

    /**
     * Field Collector Dashboard (scoped strictly to collector's own visits & assigned LGAs).
     *
     * @return array<string, mixed>
     */
    public function getCollectorDashboard(int $userId): array
    {
        $user = User::query()->findOrFail($userId);

        $visitCounts = FieldVisit::withoutGlobalScope(TenantScope::class)
            ->where('collector_id', $userId)
            ->selectRaw('visit_status, COUNT(*) as cnt')
            ->groupBy('visit_status')
            ->pluck('cnt', 'visit_status');

        $draftsCount = FieldDraft::withoutGlobalScope(TenantScope::class)
            ->where('user_id', $userId)
            ->where('sync_status', '!=', 'synced')
            ->count();

        $totalVisits = (int) $visitCounts->sum();
        $submitted = (int) ($visitCounts[VisitStatus::Submitted->value] ?? 0);
        $verified = (int) ($visitCounts[VisitStatus::Verified->value] ?? 0);
        $draftVisits = (int) ($visitCounts[VisitStatus::Draft->value] ?? 0) + $draftsCount;

        $assignedLgaIds = is_array($user->assigned_lga_ids) ? $user->assigned_lga_ids : [];
        $assignedLgas = $assignedLgaIds !== []
            ? Lga::withoutGlobalScope(TenantScope::class)->whereIn('id', $assignedLgaIds)->orderBy('name')->get(['id', 'name'])
            : collect();

        $recentVisits = FieldVisit::withoutGlobalScope(TenantScope::class)
            ->with('community:id,name')
            ->where('collector_id', $userId)
            ->latest('visit_date')
            ->limit(10)
            ->get()
            ->map(static fn (FieldVisit $v): array => [
                'id' => $v->id,
                'community' => $v->community->name ?? 'Unknown',
                'visit_date' => $v->visit_date->format('Y-m-d'),
                'status' => $v->visit_status->value,
            ])
            ->all();

        $drafts = FieldDraft::withoutGlobalScope(TenantScope::class)
            ->with('community:id,name')
            ->where('user_id', $userId)
            ->latest('updated_at')
            ->limit(10)
            ->get()
            ->map(static fn (FieldDraft $d): array => [
                'id' => $d->id,
                'draft_key' => $d->draft_key,
                'community' => $d->community->name ?? 'Unassigned',
                'sync_status' => $d->sync_status,
                'updated_at' => $d->updated_at?->diffForHumans() ?? '',
            ])
            ->all();

        return [
            'kpis' => [
                'my_visits' => $totalVisits,
                'drafts' => $draftVisits,
                'submitted' => $submitted,
                'verified' => $verified,
                'verification_rate' => $totalVisits > 0 ? round(($verified / $totalVisits) * 100, 1) : 0.0,
            ],
            'assigned_lgas' => $assignedLgas->map(static fn (Lga $l): array => ['id' => $l->id, 'name' => $l->name])->all(),
            'recent_visits' => $recentVisits,
            'drafts' => $drafts,
        ];
    }

    /**
     * Side-by-side comparison for 2–4 States plus auto-generated executive insight.
     *
     * @param  list<int>  $stateIds
     * @return array{rows: list<array<string, mixed>>, insight: string}
     */
    public function getComparisonData(array $stateIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $stateIds)));
        if ($ids === []) {
            return ['rows' => [], 'insight' => 'Select at least 2 states to compare electrification metrics.'];
        }

        $states = State::query()->whereIn('id', $ids)->orderBy('name')->get(['id', 'name', 'code']);

        $commCounts = Community::withoutGlobalScope(TenantScope::class)
            ->whereIn('state_id', $ids)
            ->selectRaw('state_id, COUNT(*) as total')
            ->groupBy('state_id')
            ->pluck('total', 'state_id');

        $reportRows = PublicReport::withoutGlobalScope(TenantScope::class)
            ->whereIn('state_id', $ids)
            ->selectRaw("state_id, COUNT(*) as total, SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_cnt, SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) as verified_cnt")
            ->groupBy('state_id')
            ->get()
            ->keyBy('state_id');

        $assessRows = Assessment::withoutGlobalScope(TenantScope::class)
            ->whereIn('state_id', $ids)
            ->whereIn('status', [AssessmentStatus::Calculated->value, AssessmentStatus::Approved->value])
            ->selectRaw('state_id, COUNT(DISTINCT community_id) as assessed_cnt, AVG(frd_score) as avg_frd, SUM(total_demand_kw) as sum_demand_kw')
            ->groupBy('state_id')
            ->get()
            ->keyBy('state_id');

        $capexRows = DB::table('cost_estimates as ce')
            ->join('recommendations as r', 'r.id', '=', 'ce.recommendation_id')
            ->whereIn('r.state_id', $ids)
            ->whereIn('ce.status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value])
            ->whereIn('r.status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value])
            ->selectRaw('r.state_id, SUM(ce.grand_total) as sum_capex, AVG(ce.cost_per_household) as avg_cost_hh')
            ->groupBy('r.state_id')
            ->get()
            ->keyBy('state_id');

        $solutionRows = Recommendation::withoutGlobalScope(TenantScope::class)
            ->whereIn('state_id', $ids)
            ->whereIn('status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value])
            ->selectRaw('state_id, solution_type, COUNT(*) as cnt')
            ->groupBy('state_id', 'solution_type')
            ->orderByDesc('cnt')
            ->get()
            ->groupBy('state_id');

        $rows = [];
        foreach ($states as $state) {
            $cCount = (int) ($commCounts[$state->id] ?? 0);
            $rRow = $reportRows->get($state->id);
            $aRow = $assessRows->get($state->id);
            $kRow = $capexRows->get($state->id);
            $topSolRow = $solutionRows->get($state->id)?->first();

            $rTotal = (int) ($rRow->total ?? 0);
            $rPending = (int) ($rRow->pending_cnt ?? 0);
            $rVerified = (int) ($rRow->verified_cnt ?? 0);
            $aCount = (int) ($aRow->assessed_cnt ?? 0);
            $avgFrd = round((float) ($aRow->avg_frd ?? 0), 1);
            $demand = round((float) ($aRow->sum_demand_kw ?? 0), 1);
            $capex = round((float) ($kRow->sum_capex ?? 0), 2);
            $avgCostHh = round((float) ($kRow->avg_cost_hh ?? 0), 2);

            $rows[] = [
                'state_id' => $state->id,
                'state_name' => $state->name,
                'state_code' => $state->code,
                'communities' => $cCount,
                'assessed' => $aCount,
                'assessed_pct' => $cCount > 0 ? round(($aCount / $cCount) * 100, 1) : 0.0,
                'avg_frd' => $avgFrd,
                'total_demand_kw' => $demand,
                'total_capex' => $capex,
                'avg_cost_per_hh' => $avgCostHh,
                'verified_pct' => $rTotal > 0 ? round(($rVerified / $rTotal) * 100, 1) : 0.0,
                'pending_reports' => $rPending,
                'top_solution' => $topSolRow !== null ? ucwords(str_replace('_', ' ', (string) $topSolRow->solution_type->value)) : 'N/A',
                'funding_gap' => $capex,
            ];
        }

        return [
            'rows' => $rows,
            'insight' => $this->generateComparisonInsight($rows),
        ];
    }

    /**
     * Public landing national stats + Top 5 Priority States (cached 1h, no personal data).
     *
     * @return array<string, mixed>
     */
    public function getPublicLandingStats(): array
    {
        $fed = $this->getFederalDashboard('all');
        $statesCovered = count(array_filter(
            $fed['state_ranking'],
            static fn (array $s): bool => $s['communities'] > 0 || $s['pending_reports'] > 0 || $s['verified_reports'] > 0,
        ));

        return [
            'communities_reported' => $fed['kpis']['reports_received'],
            'communities_assessed' => $fed['kpis']['communities_assessed'],
            'states_covered' => $statesCovered,
            'total_demand_kw' => $fed['kpis']['total_demand_kw'],
            'communities_verified' => $fed['kpis']['reports_verified'],
            'top_5_states' => array_slice($fed['state_ranking'], 0, 5),
        ];
    }

    /**
     * Cached sidebar pending counts for verification queue & reports.
     *
     * @return array{pending_reports: int}
     */
    public function getSidebarPendingCounts(?int $tenantId): array
    {
        $cacheKey = 'sidebar:pending:'.($tenantId ?? 'federal');
        $cached = $this->getCached($cacheKey);
        if ($cached !== null) {
            return ['pending_reports' => (int) ($cached['pending_reports'] ?? 0)];
        }

        $count = PublicReport::withoutGlobalScope(TenantScope::class)
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('status', ReportStatus::Pending->value)
            ->count();

        $payload = ['pending_reports' => $count];
        $this->putCache($cacheKey, $tenantId, $tenantId !== null ? 'state' : 'federal', $tenantId, $payload, now()->addMinutes(10));

        return $payload;
    }

    /**
     * Invalidates dashboard_cache entries for the affected tenant/state and federal rollups.
     */
    public function clearDashboardCache(?int $tenantId = null, ?int $stateId = null): void
    {
        DashboardCache::query()
            ->where(function ($q) use ($tenantId, $stateId): void {
                $q->where('scope', 'federal');
                if ($tenantId !== null) {
                    $q->orWhere('tenant_id', $tenantId);
                }
                if ($stateId !== null) {
                    $q->orWhere(function ($sq) use ($stateId): void {
                        $sq->where('scope', 'state')->where('scope_id', $stateId);
                    });
                }
            })
            ->delete();
    }

    /**
     * @return array{labels: list<string>, reports: list<int>, verified: list<int>, assessed: list<int>}
     */
    private function buildMonthlyTrends(): array
    {
        $start = now()->subMonths(11)->startOfMonth();
        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $m = (clone $start)->addMonths($i)->format('Y-m');
            $months[$m] = ['reports' => 0, 'verified' => 0, 'assessed' => 0];
        }

        $reports = PublicReport::withoutGlobalScope(TenantScope::class)
            ->where('created_at', '>=', $start)
            ->get(['created_at', 'status']);

        foreach ($reports as $r) {
            $key = $r->created_at?->format('Y-m');
            if ($key !== null && isset($months[$key])) {
                $months[$key]['reports']++;
                if ($r->status === ReportStatus::Verified) {
                    $months[$key]['verified']++;
                }
            }
        }

        $assessments = Assessment::withoutGlobalScope(TenantScope::class)
            ->where('created_at', '>=', $start)
            ->whereIn('status', [AssessmentStatus::Calculated->value, AssessmentStatus::Approved->value])
            ->get(['created_at']);

        foreach ($assessments as $a) {
            $key = $a->created_at?->format('Y-m');
            if ($key !== null && isset($months[$key])) {
                $months[$key]['assessed']++;
            }
        }

        return [
            'labels' => array_keys($months),
            'reports' => array_column($months, 'reports'),
            'verified' => array_column($months, 'verified'),
            'assessed' => array_column($months, 'assessed'),
        ];
    }

    /**
     * @return list<array{description: string, causer: string, log_name: string, time_ago: string}>
     */
    private function recentActivity(?int $tenantId, int $limit = 10): array
    {
        return Activity::query()
            ->with('causer')
            ->when($tenantId !== null, fn ($q) => $q->where('properties->tenant_id', $tenantId))
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(static fn (Activity $a): array => [
                'description' => $a->description,
                'causer' => $a->causer !== null && isset($a->causer->name) ? (string) $a->causer->name : 'System',
                'log_name' => (string) ($a->log_name ?? 'activity'),
                'time_ago' => $a->created_at?->diffForHumans() ?? '',
            ])
            ->all();
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function generateComparisonInsight(array $rows): string
    {
        if (count($rows) < 2) {
            return 'Select at least 2 states to generate a comparative investment insight.';
        }

        $sortedByFrd = $rows;
        usort($sortedByFrd, static fn (array $a, array $b): int => $b['avg_frd'] <=> $a['avg_frd']);
        $top = $sortedByFrd[0];
        $second = $sortedByFrd[1];

        $costCompare = $top['avg_cost_per_hh'] <= $second['avg_cost_per_hh'] ? 'lower' : 'higher';

        return sprintf(
            '%s has higher avg FRD (%.1f) than %s (%.1f) with %s CAPEX per household (%s vs %s) — prioritise %s Phase 1.',
            $top['state_name'],
            (float) $top['avg_frd'],
            $second['state_name'],
            (float) $second['avg_frd'],
            $costCompare,
            Money::formatNaira((float) $top['avg_cost_per_hh']),
            Money::formatNaira((float) $second['avg_cost_per_hh']),
            $top['state_name'],
        );
    }

    private function periodStart(string $period): ?Carbon
    {
        return match ($period) {
            'month' => now()->startOfMonth(),
            'quarter' => now()->startOfQuarter(),
            'year' => now()->startOfYear(),
            default => null,
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getCached(string $key): ?array
    {
        $row = DashboardCache::query()
            ->where('cache_key', $key)
            ->where('expires_at', '>', now())
            ->first(['payload']);

        return $row !== null ? $row->payload : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function putCache(
        string $key,
        ?int $tenantId,
        string $scope,
        ?int $scopeId,
        array $payload,
        Carbon $expiresAt,
    ): void {
        DashboardCache::query()->updateOrCreate(
            ['cache_key' => $key],
            [
                'tenant_id' => $tenantId,
                'scope' => $scope,
                'scope_id' => $scopeId,
                'payload' => $payload,
                'expires_at' => $expiresAt,
            ],
        );
    }
}
