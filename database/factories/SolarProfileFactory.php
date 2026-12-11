<?php

namespace Database\Factories;

use App\Models\SolarProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SolarProfile>
 */
class SolarProfileFactory extends Factory
{
    protected $model = SolarProfile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'state_id' => null,
            'name' => 'Nigeria Federal Default',
            'peak_sun_hours' => 5.50,
            'avg_temperature_c' => 28.5,
            'derating_factor' => 0.75,
            'monthly_ghi' => null,
            'is_default' => true,
        ];
    }
}
