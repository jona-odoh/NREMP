<?php

namespace App\Models;

use App\Enums\PlanStatus;
use App\Traits\BelongsToTenant;
use Database\Factories\InvestmentPlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property string $scope
 * @property int|null $state_id
 * @property string $name
 * @property int $plan_year
 * @property string|null $budget_cap
 * @property int $total_selected
 * @property string $total_capex
 * @property int $total_households
 * @property int $total_beneficiaries
 * @property string $total_demand_kw
 * @property PlanStatus $status
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property int $created_by
 * @property string|null $notes
 */
class InvestmentPlan extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<InvestmentPlanFactory> */
    use HasFactory;

    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'scope',
        'state_id',
        'name',
        'plan_year',
        'budget_cap',
        'total_selected',
        'total_capex',
        'total_households',
        'total_beneficiaries',
        'total_demand_kw',
        'status',
        'approved_by',
        'approved_at',
        'created_by',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'plan_year' => 'integer',
            'budget_cap' => 'decimal:2',
            'total_selected' => 'integer',
            'total_capex' => 'decimal:2',
            'total_households' => 'integer',
            'total_beneficiaries' => 'integer',
            'total_demand_kw' => 'decimal:3',
            'status' => PlanStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['tenant_id', 'name', 'plan_year', 'status', 'total_selected', 'total_capex'])
            ->logOnlyDirty();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return HasMany<InvestmentPlanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvestmentPlanItem::class)->orderBy('rank');
    }
}
