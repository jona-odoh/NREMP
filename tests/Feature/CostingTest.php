<?php

use App\Enums\CostComponent;
use App\Enums\CostUnit;
use App\Enums\SolutionType;
use App\Models\CostItem;
use App\Models\CostTemplate;
use App\Models\Recommendation;
use App\Services\CostingService;

it('calculates exact line totals, subtotal, 5% contingency, grand total, and unit KPIs at inflation 1.00 and 1.12', function (): void {
    $template = CostTemplate::factory()->create([
        'price_year' => 2026,
        'inflation_index' => 1.000,
    ]);

    CostItem::factory()->create([
        'cost_template_id' => $template->id,
        'component' => CostComponent::SolarPanels,
        'unit' => CostUnit::PerKw,
        'unit_price' => 500000.00,
        'sort_order' => 1,
    ]);
    CostItem::factory()->create([
        'cost_template_id' => $template->id,
        'component' => CostComponent::Batteries,
        'unit' => CostUnit::PerKwhBattery,
        'unit_price' => 200000.00,
        'sort_order' => 2,
    ]);
    CostItem::factory()->create([
        'cost_template_id' => $template->id,
        'component' => CostComponent::LogisticsTransport,
        'unit' => CostUnit::LumpSum,
        'unit_price' => 4000000.00,
        'sort_order' => 3,
    ]);

    $rec = new Recommendation([
        'solution_type' => SolutionType::SolarHybridMiniGrid,
        'system_size_kw' => 100.0,
        'battery_capacity_kwh' => 200.0,
        'estimated_households_served' => 200,
        'estimated_beneficiaries' => 1100,
        'reasoning_breakdown' => ['density' => 'clustered', 'terrain' => 'flat', 'security' => 'safe', 'grid_distance' => 10.0],
    ]);

    $costing = app(CostingService::class);

    // Case 1: Inflation 1.000
    // Panels: 500k * 100 = 50M; Batteries: 200k * 200 = 40M; Logistics: 4M * 1 = 4M -> Subtotal = 94M
    // Contingency 5% = 4.7M -> Grand Total = 98.7M
    $calc1 = $costing->calculate($rec, $template->fresh('items'));

    expect($calc1['subtotal'])->toBe(94000000.0)
        ->and($calc1['contingency'])->toBe(4700000.0)
        ->and($calc1['grand_total'])->toBe(98700000.0)
        ->and($calc1['per_household'])->toBe(493500.0)
        ->and($calc1['per_kw'])->toBe(987000.0);

    // Case 2: Inflation 1.120
    $template->update(['inflation_index' => 1.120]);
    $calc2 = $costing->calculate($rec, $template->fresh('items'));

    // Subtotal = 94M * 1.12 = 105,280,000; Contingency 5% = 5,264,000; Grand Total = 110,544,000
    expect($calc2['subtotal'])->toBe(105280000.0)
        ->and($calc2['contingency'])->toBe(5264000.0)
        ->and($calc2['grand_total'])->toBe(110544000.0)
        ->and($calc2['per_household'])->toBe(552720.0)
        ->and($calc2['per_kw'])->toBe(1105440.0);
});
