<?php

namespace Database\Factories;

use App\Models\Lga;
use App\Models\State;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ward>
 */
class WardFactory extends Factory
{
    protected $model = Ward::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->streetName().' Ward';

        return [
            'tenant_id' => null,
            'state_id' => State::factory(),
            'lga_id' => Lga::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
        ];
    }
}
