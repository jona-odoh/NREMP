<?php

namespace App\Actions;

use App\Enums\TenantPlan;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\Appliance;
use App\Models\CostTemplate;
use App\Models\SolarProfile;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateTenant
{
    public function __construct(
        private readonly SeedTenantGeography $seedTenantGeography,
        private readonly InviteTenantUser $inviteTenantUser,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     state_id: int|null,
     *     slug?: string|null,
     *     admin_email: string,
     *     admin_name?: string|null,
     *     plan?: TenantPlan|string,
     *     contact_phone?: string|null,
     *     created_by?: int|null,
     * }  $data
     * @return array{tenant: Tenant, admin: User, seeded: array{lgas: int, wards: int}}
     */
    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $slug = Str::slug($data['slug'] ?? $data['name']);
            $baseDomain = config('app.domain', 'remp.com.ng');
            $plan = isset($data['plan'])
                ? ($data['plan'] instanceof TenantPlan ? $data['plan'] : TenantPlan::from($data['plan']))
                : TenantPlan::State;

            $tenant = Tenant::query()->create([
                'name' => trim($data['name']),
                'slug' => $slug,
                'state_id' => $data['state_id'] ?? null,
                'domain' => $slug.'.'.$baseDomain,
                'status' => TenantStatus::Onboarding,
                'plan' => $plan,
                'contact_email' => strtolower(trim($data['admin_email'])),
                'contact_phone' => $data['contact_phone'] ?? null,
                'settings' => [
                    'timezone' => 'Africa/Lagos',
                    'currency' => 'NGN',
                ],
                'created_by' => $data['created_by'] ?? null,
            ]);

            $seeded = $this->seedTenantGeography->execute($tenant);

            RoleSeeder::seedRolesForTenant($tenant->id);

            $this->seedStubPlanningDefaults($tenant);

            $admin = $this->inviteTenantUser->execute($tenant, [
                'name' => $data['admin_name'] ?? ($tenant->name.' Administrator'),
                'email' => $data['admin_email'],
                'role' => UserRole::StateAdmin,
                'phone' => $data['contact_phone'] ?? null,
            ]);

            $tenant->update(['status' => TenantStatus::Active]);

            return [
                'tenant' => $tenant->fresh(['state']),
                'admin' => $admin,
                'seeded' => $seeded,
            ];
        });
    }

    private function seedStubPlanningDefaults(Tenant $tenant): void
    {
        $defaultAppliances = Appliance::withoutGlobalScope(TenantScope::class)
            ->whereNull('tenant_id')
            ->where('is_default', true)
            ->get();

        foreach ($defaultAppliances as $appliance) {
            Appliance::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'state_id' => $tenant->state_id,
                'name' => $appliance->name,
                'category' => $appliance->category->value,
                'wattage' => $appliance->wattage ?: $appliance->rated_watts,
                'typical_hours_per_day' => (float) $appliance->typical_hours_per_day > 0 ? $appliance->typical_hours_per_day : $appliance->daily_hours,
                'is_essential' => $appliance->is_essential,
                'is_productive' => $appliance->is_productive,
                'sort_order' => $appliance->sort_order,
                'is_active' => true,
                'rated_watts' => $appliance->wattage ?: $appliance->rated_watts,
                'daily_hours' => (float) $appliance->typical_hours_per_day > 0 ? $appliance->typical_hours_per_day : $appliance->daily_hours,
                'is_default' => false,
            ]);
        }

        $defaultTemplates = CostTemplate::withoutGlobalScope(TenantScope::class)
            ->whereNull('tenant_id')
            ->where('is_default', true)
            ->get();

        foreach ($defaultTemplates as $template) {
            CostTemplate::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'state_id' => $tenant->state_id,
                'name' => $template->name,
                'technology' => $template->technology,
                'parameters' => $template->parameters,
                'is_default' => false,
            ]);
        }

        $defaultProfiles = SolarProfile::withoutGlobalScope(TenantScope::class)
            ->whereNull('tenant_id')
            ->where('is_default', true)
            ->get();

        foreach ($defaultProfiles as $profile) {
            SolarProfile::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'state_id' => $tenant->state_id,
                'name' => $profile->name,
                'peak_sun_hours' => $profile->peak_sun_hours,
                'monthly_ghi' => $profile->monthly_ghi,
                'is_default' => false,
            ]);
        }
    }
}
