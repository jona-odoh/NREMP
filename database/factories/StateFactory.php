<?php

namespace Database\Factories;

use App\Models\State;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<State>
 */
class StateFactory extends Factory
{
    protected $model = State::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->city().' State';

        return [
            'tenant_id' => null,
            'name' => $name,
            'code' => strtoupper(fake()->unique()->lexify('??')),
            'slug' => Str::slug($name),
            'capital' => fake()->city(),
            'zone' => fake()->randomElement([
                'North Central',
                'North East',
                'North West',
                'South East',
                'South South',
                'South West',
            ]),
            'population' => fake()->numberBetween(1_500_000, 12_000_000),
            'electrification_rate' => fake()->randomFloat(2, 20, 85),
            'is_fct' => false,
        ];
    }
}
