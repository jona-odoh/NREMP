<?php

namespace App\Services;

use App\Enums\AssessmentStatus;
use App\Enums\InstitutionType;
use App\Enums\PriorityNeed;
use App\Enums\RecommendationStatus;
use App\Enums\SecurityStatus;
use App\Enums\SolutionType;
use App\Enums\TerrainType;
use App\Enums\VisitStatus;
use App\Models\Assessment;
use App\Models\CostEstimate;
use App\Models\CostTemplate;
use App\Models\FieldVisit;
use App\Models\PublicReport;
use App\Models\Recommendation;
use App\Models\User;
use App\Scopes\TenantScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RecommendationService
{
    public const string CALCULATION_VERSION = 'v2.0';

    public function __construct(
        private readonly CostingService $costingService,
    ) {}

    /**
     * Pure v2.0 decision-tree evaluation, system sizing, feasibility & confidence scoring.
     *
     * @return array{
     *     solution_type: SolutionType,
     *     solution_name: string,
     *     confidence: float,
     *     feasibility: float,
     *     reasoning: string,
     *     breakdown: array<string, mixed>,
     *     system_size_kw: float|null,
     *     battery_kwh: float|null,
     *     panel_count: int|null,
     *     households_served: int,
     *     beneficiaries: int,
     *     alternative_solution_type: SolutionType,
     *     alternative_reason: string,
     * }
     */
    public function evaluate(
        Assessment $assessment,
        ?FieldVisit $visit = null,
        ?PublicReport $report = null,
        ?SolutionType $overrideSolution = null,
    ): array {
        $assessment->loadMissing('institutions');

        $visitModel = $visit ?? $assessment->fieldVisit;
        $reportModel = $report ?? $assessment->publicReport;

        $demandKw = (float) $assessment->total_demand_kw;
        $dailyKwh = (float) $assessment->daily_energy_kwh;
        $households = $assessment->households;
        $snapshot = $assessment->parameters_snapshot;
        $frdInput = is_array($snapshot['frd_input'] ?? null) ? $snapshot['frd_input'] : [];

        $gridDistance = $visitModel?->grid_distance_km !== null ? (float) $visitModel->grid_distance_km : null;
        $density = strtolower((string) ($visitModel?->settlement_density->value ?? $snapshot['settlement_density'] ?? 'clustered'));
        $terrain = strtolower((string) ($visitModel?->terrain->value ?? TerrainType::Flat->value));
        $security = strtolower((string) ($visitModel?->security_status->value ?? SecurityStatus::Safe->value));

        $hasSchool = (bool) ($visitModel->has_school_verified ?? $frdInput['has_school'] ?? false)
            || $assessment->institutions->contains(fn ($i): bool => $i->institution_type === InstitutionType::School);
        $hasHealth = (bool) ($visitModel->has_health_centre_verified ?? $frdInput['has_health_centre'] ?? false)
            || $assessment->institutions->contains(fn ($i): bool => $i->institution_type === InstitutionType::HealthCentre);
        $hasProductive = (bool) ($visitModel->has_market_verified ?? $frdInput['has_market'] ?? false)
            || $assessment->institutions->contains(fn ($i): bool => $i->institution_type === InstitutionType::Market);

        $priorityNeed = $reportModel?->priority_need;

        // Decision Tree (strict order, first match wins)
        $solution = SolutionType::SolarHybridMiniGrid;
        $reasoning = '';

        if ($gridDistance !== null && $gridDistance < 5.0 && $demandKw >= 20.0 && $households >= 150) {
            $solution = SolutionType::GridExtensionAssessment;
            $reasoning = "Within 5km of grid ({$gridDistance} km) + high demand ({$demandKw} kW) + {$households} households — grid extension likely cheaper than off-grid. Requires grid capacity study.";
        } elseif ($households <= 30 || $demandKw < 5.0) {
            $solution = SolutionType::SolarHomeSystem;
            $reasoning = "Small / dispersed community ({$households} households, {$demandKw} kW) — individual SHS is most cost-effective.";
        } elseif ($density === 'dispersed' && $households < 100) {
            $solution = SolutionType::SolarHomeSystem;
            $reasoning = "Dispersed settlement ({$households} households) — mini-grid distribution cost too high.";
        } elseif (($hasHealth || $hasSchool) && $households < 80 && $demandKw < 15.0) {
            $solution = SolutionType::InstitutionalSolar;
            $reasoning = "Small community ({$households} households) with critical institution — prioritise school/clinic solar.";
        } elseif ($priorityNeed === PriorityNeed::WaterPumping && $households < 150) {
            $solution = SolutionType::SolarWaterPumping;
            $reasoning = "Priority need is water pumping ({$households} households) — solar pumping addresses core need.";
        } elseif ($demandKw >= 50.0 && $households >= 100 && in_array($density, ['clustered', 'dense'], true)) {
            $solution = SolutionType::SolarHybridMiniGrid;
            $reasoning = "Clustered/dense settlement, {$households} households, {$demandKw} kW demand — solar hybrid mini-grid viable.";
        } elseif ($hasProductive) {
            $solution = SolutionType::ProductiveUseSolar;
            $reasoning = 'Market / productive load present — productive-use solar unlocks local commercial income.';
        } elseif ($households < 80) {
            $solution = SolutionType::SolarHomeSystem;
            $reasoning = "Small-to-medium community ({$households} households) — Solar Home Systems provide rapid household access.";
        } else {
            $solution = SolutionType::SolarHybridMiniGrid;
            $reasoning = "Medium community ({$households} households, {$demandKw} kW) — solar hybrid mini-grid recommended.";
        }

        if ($overrideSolution !== null) {
            $solution = $overrideSolution;
        }

        // Alternative (2nd best — always distinct from primary)
        [$alternative, $alternativeReason] = $this->selectAlternative($solution, $households, $demandKw, $density);

        // System Sizing
        $isShs = $solution === SolutionType::SolarHomeSystem;
        $systemSizeKw = $isShs ? null : round($demandKw * 1.25, 1);
        $batteryKwh = $isShs ? null : round($dailyKwh * 1.5, 1);
        $panelCount = $systemSizeKw !== null ? (int) ceil(($systemSizeKw * 1000.0) / 550.0) : null;
        $beneficiaries = (int) round($households * 5.5);

        $solutionName = $systemSizeKw !== null
            ? "{$solution->label()} — ".number_format($systemSizeKw, 1).' kW'
            : "{$solution->label()} — {$households} Kits (0.3 kW/HH)";

        // Feasibility Score (0–100)
        $feasibility = 100.0;
        if ($security === SecurityStatus::Restricted->value) {
            $feasibility -= 25.0;
        } elseif ($security === SecurityStatus::Caution->value) {
            $feasibility -= 10.0;
        }

        if (in_array($terrain, [TerrainType::Riverine->value, TerrainType::Rocky->value], true)) {
            $feasibility -= 10.0;
        } elseif ($terrain === TerrainType::Hilly->value) {
            $feasibility -= 5.0;
        }

        if ($gridDistance !== null && $gridDistance > 50.0) {
            $feasibility -= 10.0;
        }

        if ($density === 'dispersed' && $solution === SolutionType::SolarHybridMiniGrid) {
            $feasibility -= 15.0;
        }

        if ($solution === SolutionType::GridExtensionAssessment && $gridDistance === null) {
            $feasibility -= 20.0;
        }

        $feasibility = max(0.0, min(100.0, round($feasibility, 2)));

        // Confidence Score (0–100)
        $confidence = 50.0;
        if ($visitModel !== null && $visitModel->visit_status === VisitStatus::Verified) {
            $confidence += 20.0;
        }
        if ($assessment->status === AssessmentStatus::Approved) {
            $confidence += 10.0;
        }
        if ($gridDistance !== null) {
            $confidence += 10.0;
        }
        if ($visitModel?->households_counted !== null) {
            $confidence += 10.0;
        }
        $confidence = min(100.0, round($confidence, 2));

        return [
            'solution_type' => $solution,
            'solution_name' => $solutionName,
            'confidence' => $confidence,
            'feasibility' => $feasibility,
            'reasoning' => $reasoning,
            'breakdown' => [
                'demand' => $demandKw,
                'households' => $households,
                'density' => $density,
                'grid_distance' => $gridDistance,
                'terrain' => $terrain,
                'security' => $security,
                'frd' => $assessment->frd_level->value,
                'shs_kit_kw' => $isShs ? 0.3 : null,
            ],
            'system_size_kw' => $systemSizeKw,
            'battery_kwh' => $batteryKwh,
            'panel_count' => $panelCount,
            'households_served' => $households,
            'beneficiaries' => $beneficiaries,
            'alternative_solution_type' => $alternative,
            'alternative_reason' => $alternativeReason,
        ];
    }

    /**
     * Generates Recommendation + CostEstimate in a single DB transaction, superseding old active records.
     *
     * @return array{recommendation: Recommendation, cost_estimate: CostEstimate}
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function generate(
        User $actor,
        Assessment $assessment,
        ?SolutionType $overrideSolution = null,
        ?string $overrideReason = null,
        ?CostTemplate $costTemplate = null,
    ): array {
        if (! Gate::forUser($actor)->allows('create', Recommendation::class)) {
            throw new AuthorizationException('You are not authorized to generate recommendations.');
        }

        if (! in_array($assessment->status, [AssessmentStatus::Calculated, AssessmentStatus::Approved], true)) {
            throw ValidationException::withMessages([
                'assessment_id' => 'Recommendations can only be generated from calculated or approved assessments.',
            ]);
        }

        if ($overrideSolution !== null && ($overrideReason === null || trim($overrideReason) === '')) {
            throw ValidationException::withMessages([
                'override_reason' => 'An override reason is required when manually changing the recommended solution.',
            ]);
        }

        $visit = $assessment->fieldVisit;
        $report = $assessment->publicReport;
        $eval = $this->evaluate($assessment, $visit, $report, $overrideSolution);

        $notes = $overrideSolution !== null
            ? 'Analyst solution override: '.trim((string) $overrideReason)
            : null;

        /** @var array{recommendation: Recommendation, cost_estimate: CostEstimate} $result */
        $result = DB::transaction(function () use ($actor, $assessment, $visit, $eval, $notes, $costTemplate): array {
            $recommendation = Recommendation::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $assessment->tenant_id,
                'state_id' => $assessment->state_id,
                'lga_id' => $assessment->lga_id,
                'ward_id' => $assessment->ward_id,
                'community_id' => $assessment->community_id,
                'assessment_id' => $assessment->id,
                'field_visit_id' => $visit?->id,
                'recommender_id' => $actor->id,
                'status' => RecommendationStatus::Generated,
                'solution_type' => $eval['solution_type']->value,
                'solution_name' => $eval['solution_name'],
                'confidence_score' => $eval['confidence'],
                'feasibility_score' => $eval['feasibility'],
                'reasoning' => $eval['reasoning'],
                'reasoning_breakdown' => $eval['breakdown'],
                'system_size_kw' => $eval['system_size_kw'],
                'battery_capacity_kwh' => $eval['battery_kwh'],
                'panel_count' => $eval['panel_count'],
                'estimated_households_served' => $eval['households_served'],
                'estimated_beneficiaries' => $eval['beneficiaries'],
                'alternative_solution_type' => $eval['alternative_solution_type']->value,
                'alternative_reason' => $eval['alternative_reason'],
                'notes' => $notes,
                'calculation_version' => self::CALCULATION_VERSION,
            ]);

            Recommendation::withoutGlobalScope(TenantScope::class)
                ->where('assessment_id', $assessment->id)
                ->where('id', '!=', $recommendation->id)
                ->whereIn('status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value])
                ->update([
                    'status' => RecommendationStatus::Superseded->value,
                    'superseded_by' => $recommendation->id,
                ]);

            $estimate = $this->costingService->createEstimate($recommendation, $costTemplate, $visit);

            return [
                'recommendation' => $recommendation->load('activeCostEstimate'),
                'cost_estimate' => $estimate,
            ];
        });

        activity('recommendations')
            ->causedBy($actor)
            ->performedOn($result['recommendation'])
            ->withProperties([
                'tenant_id' => $assessment->tenant_id,
                'state_id' => $assessment->state_id,
                'solution_type' => $eval['solution_type']->value,
                'grand_total' => (float) $result['cost_estimate']->grand_total,
            ])
            ->log('Recommendation and cost estimate generated');

        app(DashboardService::class)->clearDashboardCache($assessment->tenant_id, $assessment->state_id);

        return $result;
    }

    /**
     * Approves a Recommendation and its active CostEstimate (State Admin in own State or Federal Super Admin).
     *
     * @throws AuthorizationException
     */
    public function approve(User $actor, Recommendation $recommendation, ?string $note = null): Recommendation
    {
        if (! Gate::forUser($actor)->allows('approve', $recommendation)) {
            throw new AuthorizationException('Only a State Admin for this state or a Federal Super Admin can approve recommendations.');
        }

        DB::transaction(function () use ($actor, $recommendation, $note): void {
            $recommendation->update([
                'status' => RecommendationStatus::Approved,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'notes' => $note !== null && trim($note) !== '' ? trim($note) : $recommendation->notes,
            ]);

            $estimate = $recommendation->activeCostEstimate;
            if ($estimate !== null) {
                $estimate->update([
                    'status' => RecommendationStatus::Approved,
                    'approved_by' => $actor->id,
                    'approved_at' => now(),
                    'notes' => $note !== null && trim($note) !== '' ? trim($note) : $estimate->notes,
                ]);
            }
        });

        activity('recommendations')
            ->causedBy($actor)
            ->performedOn($recommendation)
            ->withProperties([
                'tenant_id' => $recommendation->tenant_id,
                'state_id' => $recommendation->state_id,
                'approved_by' => $actor->id,
                'note' => $note,
            ])
            ->log('Recommendation and cost estimate approved');

        return $recommendation->fresh(['activeCostEstimate']);
    }

    /**
     * @return array{0: SolutionType, 1: string}
     */
    private function selectAlternative(SolutionType $primary, int $households, float $demandKw, string $density): array
    {
        return match ($primary) {
            SolutionType::GridExtensionAssessment => [
                SolutionType::SolarHybridMiniGrid,
                'If grid feeder capacity study proves infeasible, a standalone solar hybrid mini-grid can serve the community independently.',
            ],
            SolutionType::SolarHybridMiniGrid => [
                SolutionType::SolarHomeSystem,
                'Phased deployment of individual Solar Home Systems as a lower-CAPEX alternative.',
            ],
            SolutionType::SolarHomeSystem => [
                $households >= 50 && $density !== 'dispersed' ? SolutionType::SolarHybridMiniGrid : SolutionType::InstitutionalSolar,
                'Community institutional or clustered micro-grid option if productive loads grow.',
            ],
            SolutionType::InstitutionalSolar => [
                SolutionType::SolarHomeSystem,
                'Complement institutional solar with individual household SHS kits.',
            ],
            SolutionType::SolarWaterPumping => [
                $demandKw >= 20 ? SolutionType::SolarHybridMiniGrid : SolutionType::InstitutionalSolar,
                'Expand into broader community or institutional electrification alongside water pumping.',
            ],
            SolutionType::ProductiveUseSolar => [
                SolutionType::SolarHybridMiniGrid,
                'Full solar hybrid mini-grid integrating both commercial and residential connections.',
            ],
        };
    }
}
