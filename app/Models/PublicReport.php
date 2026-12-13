<?php

namespace App\Models;

use App\Enums\ElectricitySource;
use App\Enums\OutageFrequency;
use App\Enums\PriorityNeed;
use App\Enums\ReporterType;
use App\Enums\ReportSource;
use App\Enums\ReportStatus;
use App\Traits\BelongsToTenant;
use Database\Factories\PublicReportFactory;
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
 * @property int|null $community_id
 * @property string|null $community_name
 * @property string $tracking_code
 * @property string $reporter_name
 * @property string|null $reporter_phone
 * @property string|null $reporter_email
 * @property ReporterType $reporter_type
 * @property bool $has_electricity
 * @property ElectricitySource $electricity_source
 * @property int|null $hours_per_day
 * @property OutageFrequency $outage_frequency
 * @property string $main_challenge
 * @property PriorityNeed $priority_need
 * @property int|null $households_affected
 * @property bool $has_school
 * @property bool $has_health_centre
 * @property bool $has_water_pump
 * @property bool $has_market
 * @property string|null $latitude
 * @property string|null $longitude
 * @property int|null $location_accuracy_m
 * @property string|null $photo_path
 * @property ReportStatus $status
 * @property ReportSource $source
 * @property string|null $submitted_ip
 * @property string|null $user_agent
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property string|null $verification_note
 * @property int|null $duplicate_of_id
 */
class PublicReport extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<PublicReportFactory> */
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
        'community_name',
        'tracking_code',
        'reporter_name',
        'reporter_phone',
        'reporter_email',
        'reporter_type',
        'has_electricity',
        'electricity_source',
        'hours_per_day',
        'outage_frequency',
        'main_challenge',
        'priority_need',
        'households_affected',
        'has_school',
        'has_health_centre',
        'has_water_pump',
        'has_market',
        'latitude',
        'longitude',
        'location_accuracy_m',
        'photo_path',
        'status',
        'source',
        'submitted_ip',
        'user_agent',
        'verified_by',
        'verified_at',
        'verification_note',
        'duplicate_of_id',
        'field_visit_id',
        'assigned_to',
        'consent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reporter_type' => ReporterType::class,
            'has_electricity' => 'boolean',
            'electricity_source' => ElectricitySource::class,
            'hours_per_day' => 'integer',
            'outage_frequency' => OutageFrequency::class,
            'priority_need' => PriorityNeed::class,
            'households_affected' => 'integer',
            'has_school' => 'boolean',
            'has_health_centre' => 'boolean',
            'has_water_pump' => 'boolean',
            'has_market' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'location_accuracy_m' => 'integer',
            'status' => ReportStatus::class,
            'source' => ReportSource::class,
            'verified_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['tracking_code', 'tenant_id', 'state_id', 'status', 'source', 'duplicate_of_id'])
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
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return BelongsTo<PublicReport, $this>
     */
    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_id');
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
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return HasMany<VerificationLog, $this>
     */
    public function verificationLogs(): HasMany
    {
        return $this->hasMany(VerificationLog::class)->latest();
    }

    public function resolvedCommunityName(): string
    {
        return $this->community->name ?? $this->community_name ?? 'Unspecified Community';
    }
}
