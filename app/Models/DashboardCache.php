<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $cache_key
 * @property int|null $tenant_id
 * @property string $scope
 * @property int|null $scope_id
 * @property array<string, mixed> $payload
 * @property Carbon $expires_at
 */
class DashboardCache extends Model
{
    protected $table = 'dashboard_cache';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'cache_key',
        'tenant_id',
        'scope',
        'scope_id',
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
}
