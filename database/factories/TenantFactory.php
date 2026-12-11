<?php

namespace Database\Factories;

use App\Enums\TenantPlan;
use App\Enums\TenantStatus;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->city().' State Electrification Agency';
        $slug = Str::slug($name);

        return [
            'name' => $name,
            'slug' => $slug,
            'state_id' => null,
            'domain' => $slug.'.'.config('app.domain', 'remp.com.ng'),
            'status' => TenantStatus::Active,
            'plan' => TenantPlan::State,
            'contact_email' => fake()->unique()->safeEmail(),
            'contact_phone' => '+23480'.fake()->numerify('########'),
            'logo_path' => null,
            'settings' => [],
            'created_by' => null,
        ];
    }
}
