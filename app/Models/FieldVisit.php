<?php

namespace App\Models;

use App\Enums\AccessRoadType;
use App\Enums\SecurityStatus;
use App\Enums\SettlementDensity;
use App\Enums\TerrainType;
use App\Enums\VisitStatus;
use App\Traits\BelongsToTenant;
use Database\Factories\FieldVisitFactory;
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
 * @property int|null $public_report_id
 * @property int $collector_id
 * @property Carbon $visit_date
 * @property VisitStatus $visit_status
 * @property string|null $gps_latitude
 * @property string|null $gps_longitude
 * @property int|null $gps_accuracy_m
 * @property int|null $households_counted
 * @property bool|null $has_school_verified
 * @property bool|null $has_health_centre_verified
 * @property bool|null $has_water_pump_verified
 * @property bool|null $has_market_verified
 * @property bool $has_grid_nearby
 * @property string|null $grid_distance_km
 * @property SettlementDensity $settlement_density
 * @property TerrainType $terrain
 * @property SecurityStatus $security_status
 * @property string|null $security_note
 * @property AccessRoadType $access_road
 * @property string|null $notes
 * @property array<int, string>|null $evidence_photos
 * @property Carbon|null $submitted_at
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property string|null $verification_note
 * @property string|null $rejection_reason
 */
class FieldVisit extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<FieldVisitFactory> */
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
        'public_report_id',
        'collector_id',
        'visit_date',
        'visit_status',
        'gps_latitude',
        'gps_longitude',
        'gps_accuracy_m',
        'households_counted',
        'has_school_verified',
        'has_health_centre_verified',
        'has_water_pump_verified',
        'has_market_verified',
        'has_grid_nearby',
        'grid_distance_km',
        'settlement_density',
        'terrain',
        'security_status',
        'security_note',
        'access_road',
        'notes',
        'evidence_photos',
        'submitted_at',
        'verified_by',
        'verified_at',
        'verification_note',
        'rejection_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'visit_status' => VisitStatus::class,
            'gps_latitude' => 'decimal:7',
            'gps_longitude' => 'decimal:7',
            'gps_accuracy_m' => 'integer',
            'households_counted' => 'integer',
            'has_school_verified' => 'boolean',
            'has_health_centre_verified' => 'boolean',
            'has_water_pump_verified' => 'boolean',
            'has_market_verified' => 'boolean',
            'has_grid_nearby' => 'boolean',
            'grid_distance_km' => 'decimal:2',
            'settlement_density' => SettlementDensity::class,
            'terrain' => TerrainType::class,
            'security_status' => SecurityStatus::class,
            'access_road' => AccessRoadType::class,
            'evidence_photos' => 'array',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['tenant_id', 'state_id', 'community_id', 'visit_status', 'visit_date', 'verified_by'])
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
     * @return BelongsTo<PublicReport, $this>
     */
    public function publicReport(): BelongsTo
    {
        return $this->belongsTo(PublicReport::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return HasMany<VerificationLog, $this>
     */
    public function verificationLogs(): HasMany
    {
        return $this->hasMany(VerificationLog::class)->latest();
    }
}
