<?php

namespace Database\Factories;

use App\Models\CostTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CostTemplate>
 */
class CostTemplateFactory extends Factory
{
    protected $model = CostTemplate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'state_id' => null,
            'name' => 'Federal 2026 Default Cost Template',
            'price_year' => 2026,
            'inflation_index' => 1.000,
            'currency' => 'NGN',
            'technology' => 'mini_grid',
            'parameters' => null,
            'is_default' => true,
            'is_active' => true,
            'changed_by' => null,
            'change_reason' => 'Initial 2026 cost baseline',
        ];
    }
}
