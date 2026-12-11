<?php

namespace App\Models;

use App\Enums\AssessmentStatus;
use App\Enums\FrdLevel;
use App\Traits\BelongsToTenant;
use Database\Factories\AssessmentFactory;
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
 * @property int $state_id
 * @property int $lga_id
 * @property int|null $ward_id
 * @property int $community_id
 * @property int|null $field_visit_id
 * @property int|null $public_report_id
 * @property int $assessor_id
 * @property AssessmentStatus $status
 * @property int $households
 * @property array<int, array<string, mixed>> $households_with_appliances
 * @property string $total_connected_load_kw
 * @property string $diversified_demand_kw
 * @property string $distribution_loss_kw
 * @property string $total_demand_kw
 * @property string $daily_energy_kwh
 * @property string $monthly_energy_kwh
 * @property string $yearly_energy_kwh
 * @property string $peak_demand_kw
 * @property string $solar_psh_used
 * @property string $coincidence_factor_used
 * @property string $distribution_loss_margin_used
 * @property array<string, mixed> $parameters_snapshot
 * @property FrdLevel $frd_level
 * @property string $frd_score
 * @property string|null $frd_reason
 * @property string $calculation_version
 * @property string|null $notes
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property int|null $superseded_by
 */
class Assessment extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<AssessmentFactory> */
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
        'field_visit_id',
        'public_report_id',
        'assessor_id',
        'status',
        'households',
        'households_with_appliances',
        'total_connected_load_kw',
        'diversified_demand_kw',
        'distribution_loss_kw',
        'total_demand_kw',
        'daily_energy_kwh',
        'monthly_energy_kwh',
        'yearly_energy_kwh',
        'peak_demand_kw',
        'solar_psh_used',
        'coincidence_factor_used',
        'distribution_loss_margin_used',
        'parameters_snapshot',
        'frd_level',
        'frd_score',
        'frd_reason',
        'calculation_version',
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
            'status' => AssessmentStatus::class,
            'households' => 'integer',
            'households_with_appliances' => 'array',
            'total_connected_load_kw' => 'decimal:3',
            'diversified_demand_kw' => 'decimal:3',
            'distribution_loss_kw' => 'decimal:3',
            'total_demand_kw' => 'decimal:3',
            'daily_energy_kwh' => 'decimal:2',
            'monthly_energy_kwh' => 'decimal:2',
            'yearly_energy_kwh' => 'decimal:2',
            'peak_demand_kw' => 'decimal:3',
            'solar_psh_used' => 'decimal:2',
            'coincidence_factor_used' => 'decimal:2',
            'distribution_loss_margin_used' => 'decimal:3',
            'parameters_snapshot' => 'array',
            'frd_level' => FrdLevel::class,
            'frd_score' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['tenant_id', 'state_id', 'community_id', 'status', 'total_demand_kw', 'frd_level', 'frd_score', 'superseded_by'])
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
     * @return BelongsTo<FieldVisit, $this>
     */
    public function fieldVisit(): BelongsTo
    {
        return $this->belongsTo(FieldVisit::class);
    }

    /**
     * @return BelongsTo<PublicReport, $this>
     */
    public function publicReport(): BelongsTo
    {
        return $this->belongsTo(PublicReport::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function supersededBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'superseded_by');
    }

    /**
     * @return HasMany<AssessmentInstitution, $this>
     */
    public function institutions(): HasMany
    {
        return $this->hasMany(AssessmentInstitution::class);
    }
}
