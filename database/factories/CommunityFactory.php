<?php

namespace Database\Factories;

use App\Enums\SettlementType;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Community>
 */
class CommunityFactory extends Factory
{
    protected $model = Community::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->city().' Community';

        return [
            'tenant_id' => null,
            'state_id' => State::factory(),
            'lga_id' => Lga::factory(),
            'ward_id' => Ward::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'latitude' => fake()->latitude(4.3, 13.8),
            'longitude' => fake()->longitude(2.7, 14.6),
            'settlement_type' => fake()->randomElement(SettlementType::cases()),
            'estimated_households' => fake()->numberBetween(60, 1200),
            'status' => 'active',
        ];
    }
}
