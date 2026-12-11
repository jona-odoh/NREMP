<?php

namespace Database\Factories;

use App\Models\AssessmentParameter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentParameter>
 */
class AssessmentParameterFactory extends Factory
{
    protected $model = AssessmentParameter::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'state_id' => null,
            'distribution_loss_margin' => 0.100,
            'coincidence_factor_dense' => 0.75,
            'coincidence_factor_dispersed' => 0.60,
            'coincidence_factor_clustered' => 0.70,
            'coincidence_factor_default' => 0.70,
            'system_voltage' => 230,
            'days_per_year' => 365,
            'is_active' => true,
            'changed_by' => null,
            'change_reason' => 'Initial default parameters',
        ];
    }
}
