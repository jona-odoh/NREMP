<?php

namespace Database\Factories;

use App\Enums\VerificationAction;
use App\Models\User;
use App\Models\VerificationLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VerificationLog>
 */
class VerificationLogFactory extends Factory
{
    protected $model = VerificationLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'public_report_id' => null,
            'field_visit_id' => null,
            'actor_id' => User::factory(),
            'action' => VerificationAction::Verified,
            'from_status' => 'pending',
            'to_status' => 'verified',
            'note' => 'Verified on site.',
        ];
    }
}
