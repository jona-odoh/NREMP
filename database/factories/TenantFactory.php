<?php

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Enums\TenantPlan;
use App\Enums\TenantStatus;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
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

    public function configure(): static
    {
        return $this->afterCreating(function (Tenant $tenant): void {
            if ($tenant->isPlatform() || $tenant->subscriptions()->exists()) {
                return;
            }

            $plan = SubscriptionPlan::query()->firstOrCreate(
                ['slug' => 'free-trial'],
                [
                    'name' => 'Free Trial',
                    'price_ngn' => 0,
                    'billing_cycle' => 'monthly',
                    'trial_days' => 14,
                    'max_users' => 5,
                    'max_communities' => 100,
                    'max_states' => 1,
                    'features' => ['gis' => true, 'prioritisation' => true, 'reports' => true],
                    'is_active' => true,
                    'sort_order' => 1,
                ],
            );

            $sub = TenantSubscription::query()->create([
                'tenant_id' => $tenant->id,
                'subscription_plan_id' => $plan->id,
                'status' => SubscriptionStatus::Trial,
                'starts_at' => now(),
                'ends_at' => now()->addDays(14),
                'trial_ends_at' => now()->addDays(14),
                'auto_renew' => false,
            ]);

            $tenant->updateQuietly(['subscription_id' => $sub->id]);
        });
    }
}
