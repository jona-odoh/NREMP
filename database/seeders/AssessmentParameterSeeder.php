<?php

namespace Database\Seeders;

use App\Models\AssessmentParameter;
use App\Scopes\TenantScope;
use Illuminate\Database\Seeder;

class AssessmentParameterSeeder extends Seeder
{
    public function run(): void
    {
        AssessmentParameter::withoutGlobalScope(TenantScope::class)->firstOrCreate(
            [
                'tenant_id' => null,
                'state_id' => null,
                'is_active' => true,
            ],
            [
                'distribution_loss_margin' => 0.100,
                'coincidence_factor_dense' => 0.75,
                'coincidence_factor_dispersed' => 0.60,
                'coincidence_factor_clustered' => 0.70,
                'coincidence_factor_default' => 0.70,
                'system_voltage' => 230,
                'days_per_year' => 365,
                'change_reason' => 'Federal v2.0 baseline assessment parameters.',
            ],
        );
    }
}
