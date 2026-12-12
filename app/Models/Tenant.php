<?php

namespace App\Models;

use App\Enums\TenantPlan;
use App\Enums\TenantStatus;
use App\Enums\TenantType;
use Database\Factories\TenantFactory;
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
 * @property string $name
 * @property string $slug
 * @property TenantType $tenant_type
 * @property int|null $parent_tenant_id
 * @property int|null $subscription_id
 * @property int|null $state_id
 * @property string|null $domain
 * @property TenantStatus $status
 * @property Carbon|null $trial_ends_at
 * @property TenantPlan $plan
 * @property string $contact_email
 * @property string|null $contact_phone
 * @property string|null $logo_path
 * @property array<string, mixed>|null $settings
 * @property int|null $created_by
 */
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'tenant_type',
        'parent_tenant_id',
        'subscription_id',
        'state_id',
        'domain',
        'status',
        'trial_ends_at',
        'plan',
        'contact_email',
        'contact_phone',
        'logo_path',
        'settings',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_type' => TenantType::class,
            'status' => TenantStatus::class,
            'trial_ends_at' => 'datetime',
            'plan' => TenantPlan::class,
            'settings' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'status', 'plan', 'contact_email', 'domain'])
            ->logOnlyDirty();
    }

    /**
     * @return BelongsTo<State, $this>
     */
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<Lga, $this>
     */
    public function lgas(): HasMany
    {
        return $this->hasMany(Lga::class);
    }

    /**
     * @return HasMany<Ward, $this>
     */
    public function wards(): HasMany
    {
        return $this->hasMany(Ward::class);
    }

    /**
     * @return HasMany<Community, $this>
     */
    public function communities(): HasMany
    {
        return $this->hasMany(Community::class);
    }

    /**
     * @return HasMany<Appliance, $this>
     */
    public function appliances(): HasMany
    {
        return $this->hasMany(Appliance::class);
    }

    /**
     * @return HasMany<CostTemplate, $this>
     */
    public function costTemplates(): HasMany
    {
        return $this->hasMany(CostTemplate::class);
    }

    /**
     * @return HasMany<SolarProfile, $this>
     */
    public function solarProfiles(): HasMany
    {
        return $this->hasMany(SolarProfile::class);
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_tenant_id');
    }

    /**
     * @return HasMany<Tenant, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_tenant_id');
    }

    /**
     * @return HasMany<TenantSubscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class);
    }

    /**
     * @return HasOne<TenantSubscription, $this>
     */
    public function activeSubscription(): HasOne
    {
        return $this->hasOne(TenantSubscription::class)->latestOfMany();
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isPlatform(): bool
    {
        return $this->tenant_type === TenantType::Platform || $this->slug === 'platform';
    }

    public function isSuspended(): bool
    {
        return in_array($this->status, [TenantStatus::Suspended, TenantStatus::Cancelled], true);
    }
}
