<?php

use App\Enums\UserRole;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('security enforces guest redirect, role blocks on federal dashboard, and removed public report returns 404', function () {
    // 1. Guest redirected to login on /dashboard/federal
    $this->get('/dashboard/federal')->assertRedirect(route('login'));

    $state = State::factory()->create(['code' => 'KG']);
    $tenant = Tenant::factory()->create(['state_id' => $state->id, 'slug' => 'kogi']);
    RoleSeeder::seedRolesForTenant($tenant->id);

    // 2. LGA Officer gets 403 on /dashboard/federal
    $lgaOfficer = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
    setPermissionsTeamId($tenant->id);
    $lgaOfficer->assignRole(UserRole::LgaOfficer->value);

    $this->actingAs($lgaOfficer)->get('/dashboard/federal')->assertForbidden();

    // 3. Field Collector gets 403 on /dashboard/federal
    $collector = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $state->id]);
    setPermissionsTeamId($tenant->id);
    $collector->assignRole(UserRole::FieldCollector->value);

    $this->actingAs($collector)->get('/dashboard/federal')->assertForbidden();

    // 4. Removed public report portal returns 404
    auth()->logout();
    $this->get('/report')->assertNotFound();
    $this->get('/pricing')->assertNotFound();
});
