<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $level
 * @property string $fingerprint
 * @property string $message
 * @property string|null $file
 * @property int|null $line
 * @property string|null $url
 * @property string|null $method
 * @property int|null $user_id
 * @property int|null $tenant_id
 * @property string|null $ip
 * @property string|null $user_agent
 * @property array<string, mixed>|null $context
 * @property string|null $stack_trace
 * @property int $occurrence_count
 * @property Carbon $first_seen_at
 * @property Carbon $last_seen_at
 * @property bool $is_resolved
 * @property int|null $resolved_by
 * @property Carbon|null $resolved_at
 * @property string|null $discord_message_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ErrorLog extends Model
{
    use BelongsToTenant;

    /** @var list<string> */
    protected $fillable = [
        'level',
        'fingerprint',
        'message',
        'file',
        'line',
        'url',
        'method',
        'user_id',
        'tenant_id',
        'ip',
        'user_agent',
        'context',
        'stack_trace',
        'occurrence_count',
        'first_seen_at',
        'last_seen_at',
        'is_resolved',
        'resolved_by',
        'resolved_at',
        'discord_message_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'line' => 'integer',
            'context' => 'array',
            'occurrence_count' => 'integer',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'is_resolved' => 'boolean',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<ErrorLog>  $query
     * @return Builder<ErrorLog>
     */
    public function scopeUnresolved(Builder $query): Builder
    {
        return $query->where('is_resolved', false);
    }

    /**
     * @param  Builder<ErrorLog>  $query
     * @return Builder<ErrorLog>
     */
    public function scopeForTenant(Builder $query, ?int $tenantId): Builder
    {
        if ($tenantId === null) {
            return $query->whereNull('tenant_id');
        }

        return $query->where('tenant_id', $tenantId);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
