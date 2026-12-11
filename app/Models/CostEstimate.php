<?php

namespace App\Models;

use App\Enums\RecommendationStatus;
use App\Traits\BelongsToTenant;
use Database\Factories\CostEstimateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property int $recommendation_id
 * @property int $cost_template_id
 * @property int $price_year_used
 * @property string $inflation_index_used
 * @property string $currency
 * @property RecommendationStatus $status
 * @property array<int, array<string, mixed>> $line_items
 * @property string $subtotal
 * @property string $logistics_total
 * @property string $contingency_total
 * @property string $grand_total
 * @property string $cost_per_household
 * @property string|null $cost_per_kw
 * @property string|null $cost_per_beneficiary
 * @property string|null $notes
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property int|null $superseded_by
 */
class CostEstimate extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<CostEstimateFactory> */
    use HasFactory;

    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'recommendation_id',
        'cost_template_id',
        'price_year_used',
        'inflation_index_used',
        'currency',
        'status',
        'line_items',
        'subtotal',
        'logistics_total',
        'contingency_total',
        'grand_total',
        'cost_per_household',
        'cost_per_kw',
        'cost_per_beneficiary',
        'notes',
        'approved_by',
        'approved_at',
        'superseded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_year_used' => 'integer',
            'inflation_index_used' => 'decimal:3',
            'status' => RecommendationStatus::class,
            'line_items' => 'array',
            'subtotal' => 'decimal:2',
            'logistics_total' => 'decimal:2',
            'contingency_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'cost_per_household' => 'decimal:2',
            'cost_per_kw' => 'decimal:2',
            'cost_per_beneficiary' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['tenant_id', 'recommendation_id', 'status', 'grand_total', 'approved_by', 'superseded_by'])
            ->logOnlyDirty();
    }

    /**
     * @return BelongsTo<Recommendation, $this>
     */
    public function recommendation(): BelongsTo
    {
        return $this->belongsTo(Recommendation::class);
    }

    /**
     * @return BelongsTo<CostTemplate, $this>
     */
    public function costTemplate(): BelongsTo
    {
        return $this->belongsTo(CostTemplate::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
