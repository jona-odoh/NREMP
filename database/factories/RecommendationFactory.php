<?php

namespace Database\Factories;

use App\Enums\RecommendationStatus;
use App\Enums\SolutionType;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\Lga;
use App\Models\Recommendation;
use App\Models\State;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recommendation>
 */
class RecommendationFactory extends Factory
{
    protected $model = Recommendation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'state_id' => State::factory(),
            'lga_id' => Lga::factory(),
            'ward_id' => Ward::factory(),
            'community_id' => Community::factory(),
            'assessment_id' => Assessment::factory(),
            'field_visit_id' => null,
            'recommender_id' => User::factory(),
            'status' => RecommendationStatus::Generated,
            'solution_type' => SolutionType::SolarHybridMiniGrid,
            'solution_name' => 'Solar Hybrid Mini-Grid — 100.0 kW',
            'confidence_score' => 70.00,
            'feasibility_score' => 90.00,
            'reasoning' => 'Clustered, 100+ households, 50+ kW demand — mini-grid viable.',
            'reasoning_breakdown' => [
                'demand' => 80.0,
                'households' => 150,
                'density' => 'clustered',
                'grid_distance' => 18.0,
                'terrain' => 'flat',
                'security' => 'safe',
                'frd' => 'critical',
            ],
            'system_size_kw' => 100.000,
            'battery_capacity_kwh' => 480.00,
            'panel_count' => 182,
            'estimated_households_served' => 150,
            'estimated_beneficiaries' => 825,
            'alternative_solution_type' => SolutionType::SolarHomeSystem,
            'alternative_reason' => 'Alternative off-grid phased rollout via individual Solar Home Systems.',
            'notes' => null,
            'approved_by' => null,
            'approved_at' => null,
            'superseded_by' => null,
            'calculation_version' => 'v2.0',
        ];
    }
}
