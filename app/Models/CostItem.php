<?php

namespace App\Models;

use App\Enums\CostComponent;
use App\Enums\CostUnit;
use Database\Factories\CostItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $cost_template_id
 * @property CostComponent $component
 * @property CostUnit $unit
 * @property string $unit_price
 * @property string|null $unit_description
 * @property string $min_qty
 * @property bool $is_active
 * @property int $sort_order
 */
class CostItem extends Model
{
    /** @use HasFactory<CostItemFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'cost_template_id',
        'component',
        'unit',
        'unit_price',
        'unit_description',
        'min_qty',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'component' => CostComponent::class,
            'unit' => CostUnit::class,
            'unit_price' => 'decimal:2',
            'min_qty' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<CostTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(CostTemplate::class, 'cost_template_id');
    }
}
