<?php

namespace Database\Seeders;

use App\Actions\CreateTenant;
use App\Enums\TenantPlan;
use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\State;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        RoleSeeder::seedFederalRoles();

        $subscriptionService = app(SubscriptionService::class);
        $subscriptionService->seedDefaultPlans();

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);

        $superAdmin = User::withoutGlobalScope(TenantScope::class)->firstOrCreate(
            ['email' => 'admin@remp.com.ng'],
            [
                'tenant_id' => null,
                'name' => 'Federal Super Administrator',
                'password' => Hash::make('password'),
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ],
        );

        if (! $superAdmin->hasRole(UserRole::SuperAdmin->value)) {
            $superAdmin->assignRole(UserRole::SuperAdmin->value);
        }

        setPermissionsTeamId($previousTeamId);

        // 1. SaaS Platform Tenant (Super Admin owner)
        $platformTenant = Tenant::query()->updateOrCreate(
            ['slug' => 'platform'],
            [
                'name' => 'REMP Platform',
                'tenant_type' => TenantType::Platform,
                'parent_tenant_id' => null,
                'state_id' => null,
                'status' => TenantStatus::Active,
                'plan' => TenantPlan::Federal,
                'contact_email' => 'platform@remp.com.ng',
                'created_by' => $superAdmin->id,
            ],
        );

        // 2. Federal Tenant (parent = platform)
        $federalTenant = Tenant::query()->updateOrCreate(
            ['slug' => 'federal'],
            [
                'name' => 'Federal Ministry of Power / REA',
                'tenant_type' => TenantType::Federal,
                'parent_tenant_id' => $platformTenant->id,
                'state_id' => null,
                'status' => TenantStatus::Active,
                'plan' => TenantPlan::Federal,
                'contact_email' => 'federal@remp.gov.ng',
                'created_by' => $superAdmin->id,
            ],
        );

        $fedPlan = SubscriptionPlan::query()->where('slug', 'federal-enterprise')->first();
        if ($fedPlan !== null && ! $federalTenant->subscriptions()->exists()) {
            $subscriptionService->subscribe($federalTenant, $fedPlan, null, $superAdmin);
        }

        // 3. Kogi State Tenant (parent = federal)
        $kogi = State::query()->where('code', 'KG')->first();
        if ($kogi && ! Tenant::query()->where('slug', 'kogi')->exists()) {
            app(CreateTenant::class)->execute([
                'name' => 'Kogi State Rural Electrification Agency',
                'state_id' => $kogi->id,
                'slug' => 'kogi',
                'admin_email' => 'admin@kogi.remp.com.ng',
                'admin_name' => 'Kogi State Administrator',
                'plan' => TenantPlan::State->value,
                'contact_phone' => '+2348030000001',
                'created_by' => $superAdmin->id,
            ]);
        }

        $kogiTenant = Tenant::query()->where('slug', 'kogi')->first();
        if ($kogiTenant !== null) {
            $kogiTenant->update([
                'tenant_type' => TenantType::State,
                'parent_tenant_id' => $federalTenant->id,
            ]);

            $stateProPlan = SubscriptionPlan::query()->where('slug', 'state-pro')->first();
            if ($stateProPlan !== null && ! $kogiTenant->subscriptions()->exists()) {
                $subscriptionService->subscribe($kogiTenant, $stateProPlan, null, $superAdmin);
            }
        }
    }
}
