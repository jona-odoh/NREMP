<?php

namespace Database\Seeders;

use App\Enums\CostComponent;
use App\Enums\CostUnit;
use App\Models\CostItem;
use App\Models\CostTemplate;
use App\Scopes\TenantScope;
use Illuminate\Database\Seeder;

class CostTemplateSeeder extends Seeder
{
    /**
     * Realistic 2026 NGN planning estimates for all 9 rural electrification cost components.
     *
     * @return list<array{component: CostComponent, unit: CostUnit, price: float, description: string, order: int}>
     */
    public static function federalDefaultItems(): array
    {
        return [
            ['component' => CostComponent::SolarPanels, 'unit' => CostUnit::PerKw, 'price' => 450000.00, 'description' => 'Tier 1 Monocrystalline PV, per kW (2026 estimate)', 'order' => 1],
            ['component' => CostComponent::Batteries, 'unit' => CostUnit::PerKwhBattery, 'price' => 320000.00, 'description' => 'LiFePO4 Deep-Cycle Storage, per kWh (2026 estimate)', 'order' => 2],
            ['component' => CostComponent::Inverter, 'unit' => CostUnit::PerKw, 'price' => 280000.00, 'description' => 'Hybrid Inverter & MPPT Controls, per kW (2026 estimate)', 'order' => 3],
            ['component' => CostComponent::MountingStructure, 'unit' => CostUnit::PerKw, 'price' => 120000.00, 'description' => 'Galvanized Steel Mounting & Civil Works, per kW', 'order' => 4],
            ['component' => CostComponent::WiringDistribution, 'unit' => CostUnit::PerKw, 'price' => 220000.00, 'description' => 'LV Distribution Poles, Cables & Metering, per kW', 'order' => 5],
            ['component' => CostComponent::InstallationLabour, 'unit' => CostUnit::PerKw, 'price' => 150000.00, 'description' => 'EPC Installation & Commissioning Labour, per kW', 'order' => 6],
            ['component' => CostComponent::LogisticsTransport, 'unit' => CostUnit::LumpSum, 'price' => 3500000.00, 'description' => 'Equipment Freight & Rural Site Transport (lump sum base)', 'order' => 7],
            ['component' => CostComponent::CommunityTraining, 'unit' => CostUnit::LumpSum, 'price' => 1200000.00, 'description' => 'Local Operator & Community Sensitization Training', 'order' => 8],
            ['component' => CostComponent::MonitoringMaintenance, 'unit' => CostUnit::LumpSum, 'price' => 1800000.00, 'description' => 'Remote Telemetry & Year-1 O&M Reserve', 'order' => 9],
        ];
    }

    public function run(): void
    {
        $template = CostTemplate::withoutGlobalScope(TenantScope::class)->updateOrCreate(
            [
                'tenant_id' => null,
                'state_id' => null,
                'price_year' => 2026,
                'is_default' => true,
            ],
            [
                'name' => 'Nigeria Federal 2026 Default Cost Template',
                'inflation_index' => 1.000,
                'currency' => 'NGN',
                'technology' => 'mini_grid',
                'is_active' => true,
                'change_reason' => 'Federal 2026 baseline planning cost estimates.',
            ],
        );

        foreach (self::federalDefaultItems() as $item) {
            CostItem::query()->updateOrCreate(
                [
                    'cost_template_id' => $template->id,
                    'component' => $item['component']->value,
                ],
                [
                    'unit' => $item['unit']->value,
                    'unit_price' => $item['price'],
                    'unit_description' => $item['description'],
                    'min_qty' => 0,
                    'is_active' => true,
                    'sort_order' => $item['order'],
                ],
            );
        }
    }
}
