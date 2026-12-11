<?php

namespace Database\Seeders;

use App\Actions\CreateTenant;
use App\Enums\TenantPlan;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        RoleSeeder::seedFederalRoles();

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
    }
}
