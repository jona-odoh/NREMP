<?php

namespace App\Models;

use App\Enums\ApplianceCategory;
use App\Traits\BelongsToTenant;
use Database\Factories\ApplianceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property int|null $state_id
 * @property string $name
 * @property ApplianceCategory $category
 * @property int $wattage
 * @property string $typical_hours_per_day
 * @property bool $is_essential
 * @property bool $is_productive
 * @property int $sort_order
 * @property bool $is_active
 * @property int $rated_watts
 * @property string $daily_hours
 * @property bool $is_default
 */
class Appliance extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<ApplianceFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'state_id',
        'name',
        'category',
        'wattage',
        'typical_hours_per_day',
        'is_essential',
        'is_productive',
        'sort_order',
        'is_active',
        'rated_watts',
        'daily_hours',
        'is_default',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ApplianceCategory::class,
            'wattage' => 'integer',
            'typical_hours_per_day' => 'decimal:2',
            'is_essential' => 'boolean',
            'is_productive' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'rated_watts' => 'integer',
            'daily_hours' => 'decimal:2',
            'is_default' => 'boolean',
        ];
    }
}
