<?php

namespace Database\Factories;

use App\Enums\ApplianceCategory;
use App\Models\Appliance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appliance>
 */
class ApplianceFactory extends Factory
{
    protected $model = Appliance::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'state_id' => null,
            'name' => 'LED Bulb',
            'category' => ApplianceCategory::Lighting,
            'wattage' => 10,
            'typical_hours_per_day' => 5.00,
            'is_essential' => true,
            'is_productive' => false,
            'sort_order' => 1,
            'is_active' => true,
            'rated_watts' => 10,
            'daily_hours' => 5.00,
            'is_default' => false,
        ];
    }
}
