<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $prioritisation_run_id
 * @property int|null $tenant_id
 * @property int $state_id
 * @property int $lga_id
 * @property int|null $ward_id
 * @property int $community_id
 * @property int $assessment_id
 * @property int $recommendation_id
 * @property int $cost_estimate_id
 * @property int $rank
 * @property int|null $rank_within_state
 * @property string $score_need
 * @property string $score_population
 * @property string $score_institutions
 * @property string $score_cost_effectiveness
 * @property string $score_feasibility
 * @property string $equity_bonus
 * @property string $total_score
 * @property string $demand_kw
 * @property int $households
 * @property int $beneficiaries
 * @property string $solution_type
 * @property string $grand_total
 * @property string $cost_per_household
 * @property string|null $cost_per_kw
 * @property string $frd_score
 * @property string $frd_level
 */
class PrioritisationEntry extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'prioritisation_run_id',
        'tenant_id',
        'state_id',
        'lga_id',
        'ward_id',
        'community_id',
        'assessment_id',
        'recommendation_id',
        'cost_estimate_id',
        'rank',
        'rank_within_state',
        'score_need',
        'score_population',
        'score_institutions',
        'score_cost_effectiveness',
        'score_feasibility',
        'equity_bonus',
        'total_score',
        'demand_kw',
        'households',
        'beneficiaries',
        'solution_type',
        'grand_total',
        'cost_per_household',
        'cost_per_kw',
        'frd_score',
        'frd_level',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'rank_within_state' => 'integer',
            'score_need' => 'decimal:2',
            'score_population' => 'decimal:2',
            'score_institutions' => 'decimal:2',
            'score_cost_effectiveness' => 'decimal:2',
            'score_feasibility' => 'decimal:2',
            'equity_bonus' => 'decimal:2',
            'total_score' => 'decimal:2',
            'demand_kw' => 'decimal:3',
            'households' => 'integer',
            'beneficiaries' => 'integer',
            'grand_total' => 'decimal:2',
            'cost_per_household' => 'decimal:2',
            'cost_per_kw' => 'decimal:2',
            'frd_score' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<PrioritisationRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(PrioritisationRun::class, 'prioritisation_run_id');
    }

    /**
     * @return BelongsTo<State, $this>
     */
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    /**
     * @return BelongsTo<Lga, $this>
     */
    public function lga(): BelongsTo
    {
        return $this->belongsTo(Lga::class);
    }

    /**
     * @return BelongsTo<Ward, $this>
     */
    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    /**
     * @return BelongsTo<Community, $this>
     */
    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    /**
     * @return BelongsTo<Assessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /**
     * @return BelongsTo<Recommendation, $this>
     */
    public function recommendation(): BelongsTo
    {
        return $this->belongsTo(Recommendation::class);
    }

    /**
     * @return BelongsTo<CostEstimate, $this>
     */
    public function costEstimate(): BelongsTo
    {
        return $this->belongsTo(CostEstimate::class);
    }
}
