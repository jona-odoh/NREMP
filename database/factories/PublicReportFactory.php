<?php

namespace Database\Factories;

use App\Enums\ElectricitySource;
use App\Enums\OutageFrequency;
use App\Enums\PriorityNeed;
use App\Enums\ReporterType;
use App\Enums\ReportSource;
use App\Enums\ReportStatus;
use App\Models\Community;
use App\Models\Lga;
use App\Models\PublicReport;
use App\Models\State;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublicReport>
 */
class PublicReportFactory extends Factory
{
    protected $model = PublicReport::class;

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
            'community_name' => null,
            'tracking_code' => 'NG-KG-'.date('Y').'-'.fake()->unique()->numerify('######'),
            'reporter_name' => fake()->name(),
            'reporter_phone' => '+23480'.fake()->numerify('########'),
            'reporter_email' => fake()->optional()->safeEmail(),
            'reporter_type' => fake()->randomElement(ReporterType::cases()),
            'has_electricity' => false,
            'electricity_source' => ElectricitySource::None,
            'hours_per_day' => 0,
            'outage_frequency' => OutageFrequency::Daily,
            'main_challenge' => 'Community has no grid connection and relies on kerosene lamps and costly fuel generators.',
            'priority_need' => fake()->randomElement(PriorityNeed::cases()),
            'households_affected' => fake()->numberBetween(50, 800),
            'has_school' => true,
            'has_health_centre' => fake()->boolean(),
            'has_water_pump' => fake()->boolean(),
            'has_market' => fake()->boolean(),
            'latitude' => fake()->latitude(4.5, 13.5),
            'longitude' => fake()->longitude(3.0, 14.2),
            'location_accuracy_m' => fake()->numberBetween(10, 100),
            'photo_path' => null,
            'status' => ReportStatus::Pending,
            'source' => ReportSource::Web,
            'submitted_ip' => fake()->ipv4(),
            'user_agent' => 'Mozilla/5.0',
            'verified_by' => null,
            'verified_at' => null,
            'verification_note' => null,
            'duplicate_of_id' => null,
        ];
    }
}
