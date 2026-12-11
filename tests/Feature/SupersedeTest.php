<?php

use App\Enums\AssessmentStatus;
use App\Enums\UserRole;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\AssessmentService;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;

beforeEach(function (): void {
    $this->seed([StateSeeder::class, RoleSeeder::class]);
    app(TenantContext::class)->clear();
});

it('supersedes prior active assessment when a new calculated assessment is created, while drafts do not supersede', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $tenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    RoleSeeder::seedRolesForTenant($tenant->id);

    $lga = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $community = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $tenant->id, 'state_id' => $kogi->id, 'lga_id' => $lga->id, 'ward_id' => $ward->id,
        'name' => 'Supersede Village', 'slug' => 'supersede-village',
    ]);

    $analyst = User::factory()->create(['tenant_id' => $tenant->id, 'state_id' => $kogi->id]);
    setPermissionsTeamId($tenant->id);
    $analyst->assignRole(UserRole::EnergyAnalyst->value);

    $service = app(AssessmentService::class);
    $payload = [
        'community_id' => $community->id,
        'households' => 200,
        'appliances' => [['name' => 'LED Bulb', 'wattage' => 10, 'quantity_per_household' => 3, 'hours_per_day' => 5]],
    ];

    $first = $service->createAssessment($analyst, $payload, asDraft: false);
    expect($first->status)->toBe(AssessmentStatus::Calculated);

    // Draft must NOT supersede first
    $draft = $service->createAssessment($analyst, $payload, asDraft: true);
    expect($draft->status)->toBe(AssessmentStatus::Draft)
        ->and($first->fresh()->status)->toBe(AssessmentStatus::Calculated);

    // Second calculated assessment supersedes first
    $second = $service->createAssessment($analyst, $payload, asDraft: false);

    expect($first->fresh()->status)->toBe(AssessmentStatus::Superseded)
        ->and($first->fresh()->superseded_by)->toBe($second->id)
        ->and($second->status)->toBe(AssessmentStatus::Calculated);
});
