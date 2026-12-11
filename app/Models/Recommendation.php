<?php

namespace App\Models;

use App\Enums\RecommendationStatus;
use App\Enums\SolutionType;
use App\Traits\BelongsToTenant;
use Database\Factories\RecommendationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property int $state_id
 * @property int $lga_id
 * @property int|null $ward_id
 * @property int $community_id
 * @property int $assessment_id
 * @property int|null $field_visit_id
 * @property int $recommender_id
 * @property RecommendationStatus $status
 * @property SolutionType $solution_type
 * @property string $solution_name
 * @property string $confidence_score
 * @property string $feasibility_score
 * @property string $reasoning
 * @property array<string, mixed> $reasoning_breakdown
 * @property string|null $system_size_kw
 * @property string|null $battery_capacity_kwh
 * @property int|null $panel_count
 * @property int|null $estimated_households_served
 * @property int|null $estimated_beneficiaries
 * @property SolutionType|null $alternative_solution_type
 * @property string|null $alternative_reason
 * @property string|null $notes
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property int|null $superseded_by
 * @property string $calculation_version
 */
class Recommendation extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<RecommendationFactory> */
    use HasFactory;

    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'state_id',
        'lga_id',
        'ward_id',
        'community_id',
        'assessment_id',
        'field_visit_id',
        'recommender_id',
        'status',
        'solution_type',
        'solution_name',
        'confidence_score',
        'feasibility_score',
        'reasoning',
        'reasoning_breakdown',
        'system_size_kw',
        'battery_capacity_kwh',
        'panel_count',
        'estimated_households_served',
        'estimated_beneficiaries',
        'alternative_solution_type',
        'alternative_reason',
        'notes',
        'approved_by',
        'approved_at',
        'superseded_by',
        'calculation_version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RecommendationStatus::class,
            'solution_type' => SolutionType::class,
            'confidence_score' => 'decimal:2',
            'feasibility_score' => 'decimal:2',
            'reasoning_breakdown' => 'array',
            'system_size_kw' => 'decimal:3',
            'battery_capacity_kwh' => 'decimal:2',
            'panel_count' => 'integer',
            'estimated_households_served' => 'integer',
            'estimated_beneficiaries' => 'integer',
            'alternative_solution_type' => SolutionType::class,
            'approved_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['tenant_id', 'state_id', 'community_id', 'solution_type', 'status', 'approved_by', 'superseded_by'])
            ->logOnlyDirty();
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
     * @return BelongsTo<FieldVisit, $this>
     */
    public function fieldVisit(): BelongsTo
    {
        return $this->belongsTo(FieldVisit::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recommender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recommender_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return HasMany<CostEstimate, $this>
     */
    public function costEstimates(): HasMany
    {
        return $this->hasMany(CostEstimate::class);
    }

    /**
     * @return HasOne<CostEstimate, $this>
     */
    public function activeCostEstimate(): HasOne
    {
        return $this->hasOne(CostEstimate::class)
            ->whereIn('status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value])
            ->latestOfMany();
    }
}
