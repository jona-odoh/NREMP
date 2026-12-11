<?php

namespace Database\Seeders;

use App\Enums\ApplianceCategory;
use App\Models\Appliance;
use App\Scopes\TenantScope;
use Illuminate\Database\Seeder;

class ApplianceLibrarySeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['name' => 'LED Bulb', 'category' => ApplianceCategory::Lighting, 'wattage' => 10, 'hours' => 5.0, 'essential' => true, 'productive' => false, 'order' => 1],
            ['name' => 'Phone Charger', 'category' => ApplianceCategory::Entertainment, 'wattage' => 5, 'hours' => 3.0, 'essential' => true, 'productive' => false, 'order' => 2],
            ['name' => 'Ceiling / Standing Fan', 'category' => ApplianceCategory::Cooling, 'wattage' => 75, 'hours' => 8.0, 'essential' => true, 'productive' => false, 'order' => 3],
            ['name' => 'Television (LED 32")', 'category' => ApplianceCategory::Entertainment, 'wattage' => 60, 'hours' => 4.0, 'essential' => false, 'productive' => false, 'order' => 4],
            ['name' => 'Household Refrigerator', 'category' => ApplianceCategory::Cooling, 'wattage' => 150, 'hours' => 12.0, 'essential' => false, 'productive' => false, 'order' => 5],
            ['name' => 'Community Borehole Water Pump', 'category' => ApplianceCategory::Water, 'wattage' => 750, 'hours' => 4.0, 'essential' => true, 'productive' => true, 'order' => 6],
            ['name' => 'Agro-Processing Grain Mill', 'category' => ApplianceCategory::Productive, 'wattage' => 2200, 'hours' => 5.0, 'essential' => false, 'productive' => true, 'order' => 7],
            ['name' => 'Health Centre Vaccine Fridge', 'category' => ApplianceCategory::Health, 'wattage' => 120, 'hours' => 24.0, 'essential' => true, 'productive' => false, 'order' => 8],
            ['name' => 'School Computer & Projector', 'category' => ApplianceCategory::Education, 'wattage' => 250, 'hours' => 5.0, 'essential' => false, 'productive' => false, 'order' => 9],
            ['name' => 'Cold Storage Freezer (Market)', 'category' => ApplianceCategory::Productive, 'wattage' => 300, 'hours' => 16.0, 'essential' => false, 'productive' => true, 'order' => 10],
        ];

        foreach ($defaults as $item) {
            Appliance::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                [
                    'tenant_id' => null,
                    'name' => $item['name'],
                ],
                [
                    'state_id' => null,
                    'category' => $item['category']->value,
                    'wattage' => $item['wattage'],
                    'typical_hours_per_day' => $item['hours'],
                    'is_essential' => $item['essential'],
                    'is_productive' => $item['productive'],
                    'sort_order' => $item['order'],
                    'is_active' => true,
                    'rated_watts' => $item['wattage'],
                    'daily_hours' => $item['hours'],
                    'is_default' => true,
                ],
            );
        }
    }
}
