<?php

namespace App\Services;

use App\Enums\FundingSource;
use App\Enums\PlanItemStatus;
use App\Enums\PlanStatus;
use App\Enums\PrioritisationScope;
use App\Models\InvestmentPlan;
use App\Models\InvestmentPlanItem;
use App\Models\PrioritisationRun;
use App\Models\User;
use App\Scopes\TenantScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class InvestmentPlanService
{
    /**
     * Creates an InvestmentPlan from a PrioritisationRun, selecting entries in rank order
     * until budget_cap is exhausted (if set) or up to top_n (if set), and assigning Phases 1–3.
     *
     * @param  array{
     *     name: string,
     *     plan_year: int,
     *     budget_cap?: float|null,
     *     top_n?: int|null,
     *     funding_source?: string,
     *     notes?: string|null,
     * }  $data
     *
     * @throws AuthorizationException
     */
    public function createPlanFromRun(User $actor, PrioritisationRun $run, array $data): InvestmentPlan
    {
        if (! Gate::forUser($actor)->allows('create', InvestmentPlan::class)) {
            throw new AuthorizationException('You are not authorized to create an investment plan.');
        }

        $entries = $run->entries()->orderBy('rank')->get();
        $budgetCap = isset($data['budget_cap']) ? (float) $data['budget_cap'] : null;
        $topN = isset($data['top_n']) ? (int) $data['top_n'] : null;
        $defaultFunding = FundingSource::tryFrom((string) ($data['funding_source'] ?? 'TBD')) ?? FundingSource::Tbd;

        $selected = [];
        $runningCapex = 0.0;

        foreach ($entries as $entry) {
            if ($topN !== null && count($selected) >= $topN) {
                break;
            }

            $entryCost = (float) $entry->grand_total;
            if ($budgetCap !== null && ($runningCapex + $entryCost) > $budgetCap) {
                continue;
            }

            $selected[] = $entry;
            $runningCapex += $entryCost;
        }

        $totalSelected = count($selected);
        $totalHouseholds = 0;
        $totalBeneficiaries = 0;
        $totalDemandKw = 0.0;

        foreach ($selected as $s) {
            $totalHouseholds += $s->households;
            $totalBeneficiaries += $s->beneficiaries;
            $totalDemandKw += (float) $s->demand_kw;
        }

        /** @var InvestmentPlan $plan */
        $plan = DB::transaction(function () use (
            $run,
            $actor,
            $data,
            $budgetCap,
            $selected,
            $totalSelected,
            $runningCapex,
            $totalHouseholds,
            $totalBeneficiaries,
            $totalDemandKw,
            $defaultFunding,
        ): InvestmentPlan {
            $plan = InvestmentPlan::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $run->tenant_id,
                'scope' => $run->scope === PrioritisationScope::National ? 'national' : 'state',
                'state_id' => $run->state_id,
                'name' => trim($data['name']),
                'plan_year' => (int) $data['plan_year'],
                'budget_cap' => $budgetCap,
                'total_selected' => $totalSelected,
                'total_capex' => round($runningCapex, 2),
                'total_households' => $totalHouseholds,
                'total_beneficiaries' => $totalBeneficiaries,
                'total_demand_kw' => round($totalDemandKw, 3),
                'status' => PlanStatus::Draft,
                'created_by' => $actor->id,
                'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
            ]);

            $phaseRunningCapex = 0.0;
            foreach ($selected as $idx => $entry) {
                $cost = (float) $entry->grand_total;
                $phaseRunningCapex += $cost;

                if ($budgetCap !== null && $budgetCap > 0) {
                    $ratio = $phaseRunningCapex / $budgetCap;
                    $phase = $ratio <= 0.50 ? 1 : ($ratio <= 0.80 ? 2 : 3);
                } else {
                    $posRatio = $totalSelected > 0 ? (($idx + 1) / $totalSelected) : 1.0;
                    $phase = $posRatio <= 0.34 ? 1 : ($posRatio <= 0.67 ? 2 : 3);
                }

                InvestmentPlanItem::query()->create([
                    'investment_plan_id' => $plan->id,
                    'prioritisation_entry_id' => $entry->id,
                    'community_id' => $entry->community_id,
                    'assessment_id' => $entry->assessment_id,
                    'recommendation_id' => $entry->recommendation_id,
                    'cost_estimate_id' => $entry->cost_estimate_id,
                    'rank' => $entry->rank,
                    'phase' => $phase,
                    'funding_source' => $defaultFunding->value,
                    'status' => PlanItemStatus::Planned->value,
                ]);
            }

            return $plan;
        });

        activity('investment_plans')
            ->causedBy($actor)
            ->performedOn($plan)
            ->withProperties([
                'tenant_id' => $plan->tenant_id,
                'total_selected' => $plan->total_selected,
                'total_capex' => (float) $plan->total_capex,
            ])
            ->log('Investment plan created from prioritisation run');

        return $plan->load('items');
    }

    /**
     * @return array{
     *     by_phase: array<int, array{count: int, capex: float}>,
     *     by_solution: array<string, array{count: int, capex: float}>,
     *     by_lga: array<string, array{count: int, capex: float}>,
     * }
     */
    public function getPlanSummary(InvestmentPlan $plan): array
    {
        $items = $plan->items()->with(['community.lga', 'recommendation', 'costEstimate'])->get();

        $byPhase = [
            1 => ['count' => 0, 'capex' => 0.0],
            2 => ['count' => 0, 'capex' => 0.0],
            3 => ['count' => 0, 'capex' => 0.0],
        ];
        $bySolution = [];
        $byLga = [];

        foreach ($items as $item) {
            $cost = (float) $item->costEstimate->grand_total;
            $phase = in_array($item->phase, [1, 2, 3], true) ? $item->phase : 1;
            $byPhase[$phase]['count']++;
            $byPhase[$phase]['capex'] += $cost;

            $sol = $item->recommendation->solution_type->label();
            $bySolution[$sol] ??= ['count' => 0, 'capex' => 0.0];
            $bySolution[$sol]['count']++;
            $bySolution[$sol]['capex'] += $cost;

            $lga = $item->community->lga->name ?? 'Unknown';
            $byLga[$lga] ??= ['count' => 0, 'capex' => 0.0];
            $byLga[$lga]['count']++;
            $byLga[$lga]['capex'] += $cost;
        }

        return [
            'by_phase' => $byPhase,
            'by_solution' => $bySolution,
            'by_lga' => $byLga,
        ];
    }

    /**
     * @throws AuthorizationException
     */
    public function approvePlan(User $actor, InvestmentPlan $plan): InvestmentPlan
    {
        if (! Gate::forUser($actor)->allows('approve', $plan)) {
            throw new AuthorizationException('Only State Admin or Federal Super Admin can approve investment plans.');
        }

        $plan->update([
            'status' => PlanStatus::Approved,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        return $plan->fresh();
    }

    /**
     * @throws AuthorizationException
     */
    public function publishPlan(User $actor, InvestmentPlan $plan): InvestmentPlan
    {
        if (! Gate::forUser($actor)->allows('approve', $plan)) {
            throw new AuthorizationException('Only State Admin or Federal Super Admin can publish investment plans.');
        }

        $plan->update([
            'status' => PlanStatus::Published,
        ]);

        return $plan->fresh();
    }

    /**
     * @param  array{phase?: int, funding_source?: string, status?: string, planned_start_date?: string|null, planned_end_date?: string|null, notes?: string|null}  $data
     *
     * @throws AuthorizationException
     */
    public function updatePlanItem(User $actor, InvestmentPlanItem $item, array $data): InvestmentPlanItem
    {
        $plan = $item->plan;
        if (! Gate::forUser($actor)->allows('update', $plan)) {
            throw new AuthorizationException('You are not authorized to update items in this investment plan.');
        }

        $update = [];
        if (isset($data['phase'])) {
            $update['phase'] = max(1, min(3, (int) $data['phase']));
        }
        if (isset($data['funding_source'])) {
            $update['funding_source'] = FundingSource::from($data['funding_source'])->value;
        }
        if (isset($data['status'])) {
            $update['status'] = PlanItemStatus::from($data['status'])->value;
        }
        if (array_key_exists('planned_start_date', $data)) {
            $update['planned_start_date'] = $data['planned_start_date'] !== '' ? $data['planned_start_date'] : null;
        }
        if (array_key_exists('planned_end_date', $data)) {
            $update['planned_end_date'] = $data['planned_end_date'] !== '' ? $data['planned_end_date'] : null;
        }
        if (array_key_exists('notes', $data)) {
            $update['notes'] = $data['notes'] !== '' ? $data['notes'] : null;
        }

        $item->update($update);

        return $item->fresh();
    }
}
