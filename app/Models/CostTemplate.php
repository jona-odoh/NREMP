<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Database\Factories\CostTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property int|null $state_id
 * @property string $name
 * @property int $price_year
 * @property string $inflation_index
 * @property string $currency
 * @property string $technology
 * @property array<string, mixed>|null $parameters
 * @property bool $is_default
 * @property bool $is_active
 * @property int|null $changed_by
 * @property string|null $change_reason
 */
class CostTemplate extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<CostTemplateFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'state_id',
        'name',
        'price_year',
        'inflation_index',
        'currency',
        'technology',
        'parameters',
        'is_default',
        'is_active',
        'changed_by',
        'change_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_year' => 'integer',
            'inflation_index' => 'decimal:3',
            'parameters' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<CostItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CostItem::class)->orderBy('sort_order');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
