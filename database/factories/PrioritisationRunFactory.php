<?php

namespace Database\Factories;

use App\Enums\PrioritisationScope;
use App\Enums\PrioritisationStatus;
use App\Models\PrioritisationRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrioritisationRun>
 */
class PrioritisationRunFactory extends Factory
{
    protected $model = PrioritisationRun::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'scope' => PrioritisationScope::State,
            'state_id' => null,
            'lga_id' => null,
            'name' => 'Q1 2027 Prioritisation Run',
            'weights_snapshot' => [
                'need' => 30,
                'population' => 25,
                'institutions' => 20,
                'cost_effectiveness' => 15,
                'feasibility' => 10,
                'equity_modifier' => false,
                'equity_boost' => 0.0,
            ],
            'equity_modifier_enabled' => false,
            'equity_boost_value' => 0.00,
            'total_communities_ranked' => 0,
            'total_capex' => 0,
            'created_by' => User::factory(),
            'status' => PrioritisationStatus::Draft,
            'published_at' => null,
            'notes' => null,
        ];
    }
}
