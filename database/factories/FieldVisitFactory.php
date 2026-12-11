<?php

namespace Database\Factories;

use App\Enums\AccessRoadType;
use App\Enums\SecurityStatus;
use App\Enums\SettlementDensity;
use App\Enums\TerrainType;
use App\Enums\VisitStatus;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\State;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FieldVisit>
 */
class FieldVisitFactory extends Factory
{
    protected $model = FieldVisit::class;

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
            'public_report_id' => null,
            'collector_id' => User::factory(),
            'visit_date' => now()->toDateString(),
            'visit_status' => VisitStatus::Draft,
            'gps_latitude' => fake()->latitude(4.5, 13.5),
            'gps_longitude' => fake()->longitude(3.0, 14.2),
            'gps_accuracy_m' => fake()->numberBetween(5, 50),
            'households_counted' => fake()->numberBetween(80, 900),
            'has_school_verified' => true,
            'has_health_centre_verified' => fake()->boolean(),
            'has_water_pump_verified' => fake()->boolean(),
            'has_market_verified' => fake()->boolean(),
            'has_grid_nearby' => false,
            'grid_distance_km' => null,
            'settlement_density' => SettlementDensity::Clustered,
            'terrain' => TerrainType::Flat,
            'security_status' => SecurityStatus::Safe,
            'security_note' => null,
            'access_road' => AccessRoadType::Seasonal,
            'notes' => 'Field verification completed with community elders.',
            'evidence_photos' => [],
            'submitted_at' => null,
            'verified_by' => null,
            'verified_at' => null,
            'verification_note' => null,
            'rejection_reason' => null,
        ];
    }
}
