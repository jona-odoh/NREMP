<?php

namespace App\Models;

use App\Enums\SettlementType;
use App\Traits\BelongsToTenant;
use Database\Factories\CommunityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property int $state_id
 * @property int $lga_id
 * @property int $ward_id
 * @property string $name
 * @property string $slug
 * @property string|null $latitude
 * @property string|null $longitude
 * @property SettlementType $settlement_type
 * @property int|null $estimated_households
 * @property string $status
 */
class Community extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<CommunityFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'state_id',
        'lga_id',
        'ward_id',
        'name',
        'slug',
        'latitude',
        'longitude',
        'settlement_type',
        'estimated_households',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'settlement_type' => SettlementType::class,
            'estimated_households' => 'integer',
        ];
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
