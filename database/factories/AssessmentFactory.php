<?php

namespace Database\Factories;

use App\Enums\AssessmentStatus;
use App\Enums\FrdLevel;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assessment>
 */
class AssessmentFactory extends Factory
{
    protected $model = Assessment::class;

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
            'field_visit_id' => null,
            'public_report_id' => null,
            'assessor_id' => User::factory(),
            'status' => AssessmentStatus::Calculated,
            'households' => 100,
            'households_with_appliances' => [
                ['appliance_id' => null, 'name' => 'LED Bulb', 'wattage' => 10, 'quantity_per_household' => 3, 'hours_per_day' => 5, 'total_watts' => 30],
            ],
            'total_connected_load_kw' => 3.000,
            'diversified_demand_kw' => 2.100,
            'distribution_loss_kw' => 0.210,
            'total_demand_kw' => 2.310,
            'daily_energy_kwh' => 15.00,
            'monthly_energy_kwh' => 450.00,
            'yearly_energy_kwh' => 5475.00,
            'peak_demand_kw' => 2.310,
            'solar_psh_used' => 5.50,
            'coincidence_factor_used' => 0.70,
            'distribution_loss_margin_used' => 0.100,
            'parameters_snapshot' => [
                'distribution_loss_margin' => 0.10,
                'coincidence_factor_default' => 0.70,
                'solar_psh' => 5.50,
            ],
            'frd_level' => FrdLevel::Moderate,
            'frd_score' => 45.00,
            'frd_reason' => 'Moderate need assessment.',
            'calculation_version' => 'v2.0',
            'notes' => null,
            'approved_by' => null,
            'approved_at' => null,
            'superseded_by' => null,
        ];
    }
}
