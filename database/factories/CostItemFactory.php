<?php

namespace Database\Factories;

use App\Enums\CostComponent;
use App\Enums\CostUnit;
use App\Models\CostItem;
use App\Models\CostTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CostItem>
 */
class CostItemFactory extends Factory
{
    protected $model = CostItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cost_template_id' => CostTemplate::factory(),
            'component' => CostComponent::SolarPanels,
            'unit' => CostUnit::PerKw,
            'unit_price' => 450000.00,
            'unit_description' => 'Tier 1 Monocrystalline PV, per kW',
            'min_qty' => 0,
            'is_active' => true,
            'sort_order' => 1,
        ];
    }
}
