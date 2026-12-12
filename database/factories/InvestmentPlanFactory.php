<?php

namespace Database\Factories;

use App\Enums\PlanStatus;
use App\Models\InvestmentPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvestmentPlan>
 */
class InvestmentPlanFactory extends Factory
{
    protected $model = InvestmentPlan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'scope' => 'state',
            'state_id' => null,
            'name' => '2027 Investment Plan — Phase 1',
            'plan_year' => 2027,
            'budget_cap' => 500000000.00,
            'total_selected' => 0,
            'total_capex' => 0,
            'total_households' => 0,
            'total_beneficiaries' => 0,
            'total_demand_kw' => 0,
            'status' => PlanStatus::Draft,
            'approved_by' => null,
            'approved_at' => null,
            'created_by' => User::factory(),
            'notes' => null,
        ];
    }
}
