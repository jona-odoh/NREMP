<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $cache_key
 * @property int|null $tenant_id
 * @property array<string, mixed> $payload
 * @property Carbon $expires_at
 */
class MapCache extends Model
{
    protected $table = 'map_cache';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'cache_key',
        'tenant_id',
        'payload',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
