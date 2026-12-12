<?php

namespace App\Models;

use App\Enums\PrioritisationScope;
use App\Enums\PrioritisationStatus;
use App\Traits\BelongsToTenant;
use Database\Factories\PrioritisationRunFactory;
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
 * @property PrioritisationScope $scope
 * @property int|null $state_id
 * @property int|null $lga_id
 * @property string $name
 * @property array<string, mixed> $weights_snapshot
 * @property bool $equity_modifier_enabled
 * @property string $equity_boost_value
 * @property int $total_communities_ranked
 * @property string $total_capex
 * @property int $created_by
 * @property PrioritisationStatus $status
 * @property Carbon|null $published_at
 * @property string|null $notes
 */
class PrioritisationRun extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<PrioritisationRunFactory> */
    use HasFactory;

    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'scope',
        'state_id',
        'lga_id',
        'name',
        'weights_snapshot',
        'equity_modifier_enabled',
        'equity_boost_value',
        'total_communities_ranked',
        'total_capex',
        'created_by',
        'status',
        'published_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope' => PrioritisationScope::class,
            'weights_snapshot' => 'array',
            'equity_modifier_enabled' => 'boolean',
            'equity_boost_value' => 'decimal:2',
            'total_communities_ranked' => 'integer',
            'total_capex' => 'decimal:2',
            'status' => PrioritisationStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['tenant_id', 'scope', 'name', 'status', 'total_communities_ranked', 'total_capex'])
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
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<PrioritisationEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(PrioritisationEntry::class)->orderBy('rank');
    }
}
