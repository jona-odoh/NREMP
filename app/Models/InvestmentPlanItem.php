<?php

namespace App\Models;

use App\Enums\FundingSource;
use App\Enums\PlanItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $investment_plan_id
 * @property int|null $prioritisation_entry_id
 * @property int $community_id
 * @property int $assessment_id
 * @property int $recommendation_id
 * @property int $cost_estimate_id
 * @property int $rank
 * @property int $phase
 * @property Carbon|null $planned_start_date
 * @property Carbon|null $planned_end_date
 * @property FundingSource $funding_source
 * @property PlanItemStatus $status
 * @property string|null $notes
 */
class InvestmentPlanItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'investment_plan_id',
        'prioritisation_entry_id',
        'community_id',
        'assessment_id',
        'recommendation_id',
        'cost_estimate_id',
        'rank',
        'phase',
        'planned_start_date',
        'planned_end_date',
        'funding_source',
        'status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'phase' => 'integer',
            'planned_start_date' => 'date',
            'planned_end_date' => 'date',
            'funding_source' => FundingSource::class,
            'status' => PlanItemStatus::class,
        ];
    }

    /**
     * @return BelongsTo<InvestmentPlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(InvestmentPlan::class, 'investment_plan_id');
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
