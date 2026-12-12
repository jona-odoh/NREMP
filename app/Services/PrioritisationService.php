<?php

namespace App\Services;

use App\Enums\AssessmentStatus;
use App\Enums\PrioritisationScope;
use App\Enums\PrioritisationStatus;
use App\Enums\RecommendationStatus;
use App\Models\Assessment;
use App\Models\FieldVisit;
use App\Models\PrioritisationEntry;
use App\Models\PrioritisationRun;
use App\Models\Recommendation;
use App\Models\State;
use App\Models\User;
use App\Scopes\TenantScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PrioritisationService
{
    /**
     * @return array{need: int, population: int, institutions: int, cost_effectiveness: int, feasibility: int}
     */
    public function defaultWeights(): array
    {
        return [
            'need' => 30,
            'population' => 25,
            'institutions' => 20,
            'cost_effectiveness' => 15,
            'feasibility' => 10,
        ];
    }

    /**
     * Validates that the 5 prioritisation weights sum to exactly 100.
     *
     * @param  array<string, int|float>  $weights
     *
     * @throws ValidationException
     */
    public function validateWeights(array $weights): void
    {
        $sum = (float) ($weights['need'] ?? 0)
            + (float) ($weights['population'] ?? 0)
            + (float) ($weights['institutions'] ?? 0)
            + (float) ($weights['cost_effectiveness'] ?? 0)
            + (float) ($weights['feasibility'] ?? 0);

        if (abs($sum - 100.0) > 0.01) {
            throw ValidationException::withMessages([
                'weights' => "Prioritisation weights must sum to 100 (currently {$sum}).",
            ]);
        }
    }

    /**
     * Pure scoring function for a single community (0–100).
     *
     * @param  array{
     *     frd_score: float,
     *     households: int,
     *     institution_types_count: int,
     *     cost_per_household: float,
     *     feasibility_score: float,
     * }  $input
     * @param  array{need?: int|float, population?: int|float, institutions?: int|float, cost_effectiveness?: int|float, feasibility?: int|float}  $weights
     * @return array{
     *     score_need: float,
     *     score_population: float,
     *     score_institutions: float,
     *     score_cost_effectiveness: float,
     *     score_feasibility: float,
     *     equity_bonus: float,
     *     total_score: float,
     * }
     */
    public function scoreCommunity(array $input, array $weights = [], float $equityBonus = 0.0): array
    {
        $w = array_merge($this->defaultWeights(), $weights);

        $frdScore = max(0.0, min(100.0, (float) $input['frd_score']));
        $households = max(0, (int) $input['households']);
        $instCount = max(0, (int) $input['institution_types_count']);
        $costPerHh = max(0.0, (float) $input['cost_per_household']);
        $feasibility = max(0.0, min(100.0, (float) $input['feasibility_score']));

        $scoreNeed = round($frdScore * ($w['need'] / 100.0), 2);
        $popRaw = min(($households / 1000.0) * 100.0, 100.0);
        $scorePopulation = round($popRaw * ($w['population'] / 100.0), 2);

        $instRaw = min($instCount * (100.0 / 6.0), 100.0);
        $scoreInstitutions = round($instRaw * ($w['institutions'] / 100.0), 2);

        $costRaw = max(0.0, min(100.0, 100.0 - ($costPerHh / 5000.0)));
        $scoreCost = round($costRaw * ($w['cost_effectiveness'] / 100.0), 2);

        $scoreFeasibility = round($feasibility * ($w['feasibility'] / 100.0), 2);

        $equity = max(0.0, round($equityBonus, 2));
        $total = min(100.0, round($scoreNeed + $scorePopulation + $scoreInstitutions + $scoreCost + $scoreFeasibility + $equity, 2));

        return [
            'score_need' => $scoreNeed,
            'score_population' => $scorePopulation,
            'score_institutions' => $scoreInstitutions,
            'score_cost_effectiveness' => $scoreCost,
            'score_feasibility' => $scoreFeasibility,
            'equity_bonus' => $equity,
            'total_score' => $total,
        ];
    }

    /**
     * Pure ranking function: total_score DESC, tie-breaker FRD DESC -> households DESC -> cost_per_household ASC.
     * Assigns global rank (1..N) and rank_within_state (1..N per state_id).
     *
     * @param  list<array<string, mixed>>  $entries
     * @return list<array<string, mixed>>
     */
    public function rankEntries(array $entries): array
    {
        usort($entries, static function (array $a, array $b): int {
            return [$b['total_score'], $b['frd_score'], $b['households'], $a['cost_per_household']]
                <=> [$a['total_score'], $a['frd_score'], $a['households'], $b['cost_per_household']];
        });

        $stateCounters = [];
        foreach ($entries as $idx => &$entry) {
            $entry['rank'] = $idx + 1;
            $stateId = (int) ($entry['state_id'] ?? 0);
            $stateCounters[$stateId] = ($stateCounters[$stateId] ?? 0) + 1;
            $entry['rank_within_state'] = $stateCounters[$stateId];
        }
        unset($entry);

        return $entries;
    }

    /**
     * Returns IDs of the lowest quartile (bottom 25%) of States by electrification_rate.
     *
     * @return list<int>
     */
    public function lowestElectrificationQuartileStateIds(): array
    {
        $states = State::query()
            ->whereNotNull('electrification_rate')
            ->orderBy('electrification_rate')
            ->pluck('id')
            ->all();

        if ($states === []) {
            return [];
        }

        $quartileSize = max(1, (int) floor(count($states) * 0.25));

        return array_slice($states, 0, $quartileSize);
    }

    /**
     * Creates a PrioritisationRun and ranks all eligible communities (active Assessment + Recommendation + CostEstimate).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function createRun(User $actor, array $data): PrioritisationRun
    {
        $scope = PrioritisationScope::from((string) ($data['scope'] ?? 'state'));
        $stateId = isset($data['state_id']) && $data['state_id'] !== '' ? (int) $data['state_id'] : null;
        $lgaId = isset($data['lga_id']) && $data['lga_id'] !== '' ? (int) $data['lga_id'] : null;

        if (! Gate::forUser($actor)->allows('create', [PrioritisationRun::class, $scope->value, $stateId])) {
            throw new AuthorizationException('You are not authorized to create a prioritisation run for this scope.');
        }

        /** @var array<string, int|float> $weights */
        $weights = array_merge($this->defaultWeights(), is_array($data['weights'] ?? null) ? $data['weights'] : []);
        $this->validateWeights($weights);

        // Equity modifier is STRICTLY national-only; forced OFF for state/lga runs.
        $equityEnabled = $scope === PrioritisationScope::National && (bool) ($data['equity_modifier_enabled'] ?? false);
        $equityBoost = $equityEnabled ? max(0.0, min(10.0, (float) ($data['equity_boost_value'] ?? 5.0))) : 0.0;

        $tenantId = $scope === PrioritisationScope::National
            ? null
            : (isset($data['tenant_id']) ? (int) $data['tenant_id'] : $actor->tenant_id);

        $lowestQuartileStateIds = $equityEnabled ? $this->lowestElectrificationQuartileStateIds() : [];

        // Fetch active recommendations with active assessment and active cost estimate
        $recQuery = Recommendation::withoutGlobalScope(TenantScope::class)
            ->with(['assessment.institutions', 'activeCostEstimate', 'fieldVisit', 'community'])
            ->whereIn('status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value])
            ->whereHas('assessment', fn ($q) => $q->whereIn('status', [AssessmentStatus::Calculated->value, AssessmentStatus::Approved->value]))
            ->whereHas('activeCostEstimate');

        if ($tenantId !== null) {
            $recQuery->where('tenant_id', $tenantId);
        }
        if ($scope === PrioritisationScope::State && $stateId !== null) {
            $recQuery->where('state_id', $stateId);
        }
        if ($scope === PrioritisationScope::Lga && $lgaId !== null) {
            $recQuery->where('lga_id', $lgaId);
        }

        $recommendations = $recQuery->get()->unique('community_id')->values();

        $rawEntries = [];
        foreach ($recommendations as $rec) {
            $assessment = $rec->assessment;
            $estimate = $rec->activeCostEstimate;
            if ($estimate === null) {
                continue;
            }

            $instTypesCount = $this->countInstitutionTypes($assessment, $rec->fieldVisit);
            $bonus = ($equityEnabled && in_array($rec->state_id, $lowestQuartileStateIds, true)) ? $equityBoost : 0.0;

            $scored = $this->scoreCommunity([
                'frd_score' => (float) $assessment->frd_score,
                'households' => $assessment->households,
                'institution_types_count' => $instTypesCount,
                'cost_per_household' => (float) $estimate->cost_per_household,
                'feasibility_score' => (float) $rec->feasibility_score,
            ], $weights, $bonus);

            $rawEntries[] = [
                'tenant_id' => $rec->tenant_id,
                'state_id' => $rec->state_id,
                'lga_id' => $rec->lga_id,
                'ward_id' => $rec->ward_id,
                'community_id' => $rec->community_id,
                'assessment_id' => $assessment->id,
                'recommendation_id' => $rec->id,
                'cost_estimate_id' => $estimate->id,
                'score_need' => $scored['score_need'],
                'score_population' => $scored['score_population'],
                'score_institutions' => $scored['score_institutions'],
                'score_cost_effectiveness' => $scored['score_cost_effectiveness'],
                'score_feasibility' => $scored['score_feasibility'],
                'equity_bonus' => $scored['equity_bonus'],
                'total_score' => $scored['total_score'],
                'demand_kw' => (float) $assessment->total_demand_kw,
                'households' => $assessment->households,
                'beneficiaries' => (int) ($rec->estimated_beneficiaries ?? round($assessment->households * 5.5)),
                'solution_type' => $rec->solution_type->value,
                'grand_total' => (float) $estimate->grand_total,
                'cost_per_household' => (float) $estimate->cost_per_household,
                'cost_per_kw' => $estimate->cost_per_kw !== null ? (float) $estimate->cost_per_kw : null,
                'frd_score' => (float) $assessment->frd_score,
                'frd_level' => $assessment->frd_level->value,
            ];
        }

        $ranked = $this->rankEntries($rawEntries);
        $totalCapex = array_sum(array_column($ranked, 'grand_total'));

        $weightsSnapshot = array_merge($weights, [
            'equity_modifier' => $equityEnabled,
            'equity_boost' => $equityBoost,
        ]);

        /** @var PrioritisationRun $run */
        $run = DB::transaction(function () use ($tenantId, $scope, $stateId, $lgaId, $data, $weightsSnapshot, $equityEnabled, $equityBoost, $ranked, $totalCapex, $actor): PrioritisationRun {
            $run = PrioritisationRun::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenantId,
                'scope' => $scope->value,
                'state_id' => $stateId,
                'lga_id' => $lgaId,
                'name' => trim((string) $data['name']),
                'weights_snapshot' => $weightsSnapshot,
                'equity_modifier_enabled' => $equityEnabled,
                'equity_boost_value' => $equityBoost,
                'total_communities_ranked' => count($ranked),
                'total_capex' => round($totalCapex, 2),
                'created_by' => $actor->id,
                'status' => PrioritisationStatus::Draft,
                'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
            ]);

            $now = now();
            $insertRows = [];
            foreach ($ranked as $entry) {
                $insertRows[] = array_merge($entry, [
                    'prioritisation_run_id' => $run->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach (array_chunk($insertRows, 200) as $chunk) {
                PrioritisationEntry::query()->insert($chunk);
            }

            return $run;
        });

        activity('prioritisation')
            ->causedBy($actor)
            ->performedOn($run)
            ->withProperties([
                'tenant_id' => $run->tenant_id,
                'scope' => $run->scope->value,
                'total_communities_ranked' => $run->total_communities_ranked,
                'total_capex' => (float) $run->total_capex,
            ])
            ->log('Prioritisation run executed');

        app(DashboardService::class)->clearDashboardCache($run->tenant_id, $run->state_id);

        return $run->load('entries');
    }

    /**
     * @throws AuthorizationException
     */
    public function publishRun(User $actor, PrioritisationRun $run): PrioritisationRun
    {
        if (! Gate::forUser($actor)->allows('publish', $run)) {
            throw new AuthorizationException('Only State Admin or Federal Super Admin can publish prioritisation runs.');
        }

        $run->update([
            'status' => PrioritisationStatus::Published,
            'published_at' => now(),
        ]);

        return $run->fresh();
    }

    private function countInstitutionTypes(Assessment $assessment, ?FieldVisit $visit): int
    {
        $types = [];

        foreach ($assessment->institutions as $inst) {
            $types[] = $inst->institution_type->value;
        }

        if ($visit !== null) {
            if ($visit->has_school_verified) {
                $types[] = 'school';
            }
            if ($visit->has_health_centre_verified) {
                $types[] = 'health_centre';
            }
            if ($visit->has_water_pump_verified) {
                $types[] = 'water_pump';
            }
            if ($visit->has_market_verified) {
                $types[] = 'market';
            }
        }

        $snapshot = $assessment->parameters_snapshot;
        $frdInput = is_array($snapshot['frd_input'] ?? null) ? $snapshot['frd_input'] : [];
        foreach (['school', 'health_centre', 'water_pump', 'market'] as $t) {
            if (! empty($frdInput["has_{$t}"])) {
                $types[] = $t;
            }
        }

        return count(array_unique($types));
    }
}
