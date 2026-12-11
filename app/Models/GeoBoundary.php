<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property string $level
 * @property int|null $state_id
 * @property int|null $lga_id
 * @property int|null $ward_id
 * @property string $name
 * @property string|null $code
 * @property array<string, mixed> $geojson
 * @property string $centroid_lat
 * @property string $centroid_lng
 * @property string|null $bbox_north
 * @property string|null $bbox_south
 * @property string|null $bbox_east
 * @property string|null $bbox_west
 * @property string $source
 * @property int $version
 */
class GeoBoundary extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'level',
        'state_id',
        'lga_id',
        'ward_id',
        'name',
        'code',
        'geojson',
        'centroid_lat',
        'centroid_lng',
        'bbox_north',
        'bbox_south',
        'bbox_east',
        'bbox_west',
        'source',
        'version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'geojson' => 'array',
            'centroid_lat' => 'decimal:7',
            'centroid_lng' => 'decimal:7',
            'bbox_north' => 'decimal:7',
            'bbox_south' => 'decimal:7',
            'bbox_east' => 'decimal:7',
            'bbox_west' => 'decimal:7',
            'version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<State, $this>
     */
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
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
}
