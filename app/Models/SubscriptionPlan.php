<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $price_ngn
 * @property string $billing_cycle
 * @property int $trial_days
 * @property int $max_users
 * @property int $max_communities
 * @property int $max_states
 * @property array<string, bool>|null $features
 * @property bool $is_active
 * @property int $sort_order
 */
class SubscriptionPlan extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'price_ngn',
        'billing_cycle',
        'trial_days',
        'max_users',
        'max_communities',
        'max_states',
        'features',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_ngn' => 'decimal:2',
            'trial_days' => 'integer',
            'max_users' => 'integer',
            'max_communities' => 'integer',
            'max_states' => 'integer',
            'features' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<TenantSubscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class);
    }
}
