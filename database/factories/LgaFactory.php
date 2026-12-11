<?php

namespace Database\Factories;

use App\Models\Lga;
use App\Models\State;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Lga>
 */
class LgaFactory extends Factory
{
    protected $model = Lga::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->city();

        return [
            'tenant_id' => null,
            'state_id' => State::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'headquarters' => $name,
            'population' => fake()->numberBetween(80_000, 500_000),
        ];
    }
}
