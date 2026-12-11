<?php

namespace Database\Factories;

use App\Enums\RecommendationStatus;
use App\Models\CostEstimate;
use App\Models\CostTemplate;
use App\Models\Recommendation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CostEstimate>
 */
class CostEstimateFactory extends Factory
{
    protected $model = CostEstimate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'recommendation_id' => Recommendation::factory(),
            'cost_template_id' => CostTemplate::factory(),
            'price_year_used' => 2026,
            'inflation_index_used' => 1.000,
            'currency' => 'NGN',
            'status' => RecommendationStatus::Generated,
            'line_items' => [],
            'subtotal' => 100000000.00,
            'logistics_total' => 5000000.00,
            'contingency_total' => 5000000.00,
            'grand_total' => 105000000.00,
            'cost_per_household' => 700000.00,
            'cost_per_kw' => 1050000.00,
            'cost_per_beneficiary' => 127272.73,
            'notes' => null,
            'approved_by' => null,
            'approved_at' => null,
            'superseded_by' => null,
        ];
    }
}
