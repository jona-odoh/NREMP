<?php

use App\Enums\DraftSyncStatus;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Community;
use App\Models\FieldDraft;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StateSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed(StateSeeder::class);
    $this->seed(RoleSeeder::class);
    app(TenantContext::class)->clear();
});

it('syncs offline drafts via Sanctum API and flags conflicts without overwriting verified visits', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    RoleSeeder::seedRolesForTenant($kogiTenant->id);

    $okene = Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'name' => 'Okene', 'slug' => 'okene',
    ]);
    $ward = Ward::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'name' => 'Bariki', 'slug' => 'bariki',
    ]);
    $communityA = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $ward->id,
        'name' => 'Abuga Village', 'slug' => 'abuga-village',
    ]);
    $communityB = Community::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $okene->id, 'ward_id' => $ward->id,
        'name' => 'Obehira Village', 'slug' => 'obehira-village',
    ]);

    $collector = User::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id,
        'lga_id' => $okene->id, 'assigned_lga_ids' => [$okene->id],
    ]);
    $officer = User::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id,
        'lga_id' => $okene->id, 'assigned_lga_ids' => [$okene->id],
    ]);
    setPermissionsTeamId($kogiTenant->id);
    $collector->assignRole(UserRole::FieldCollector->value);
    $officer->assignRole(UserRole::LgaOfficer->value);

    // Existing verified visit on communityB
    $verifiedVisit = FieldVisit::factory()->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'lga_id' => $okene->id,
        'ward_id' => $ward->id,
        'community_id' => $communityB->id,
        'collector_id' => $collector->id,
        'visit_date' => now()->toDateString(),
        'visit_status' => VisitStatus::Verified,
        'households_counted' => 500,
        'verified_by' => $officer->id,
        'verified_at' => now(),
    ]);

    Sanctum::actingAs($collector);

    $response = $this->postJson('/api/v1/field/drafts/sync', [
        'drafts' => [
            [
                'draft_key' => 'draft-clean-001',
                'community_id' => $communityA->id,
                'payload' => [
                    'state_id' => $kogi->id,
                    'lga_id' => $okene->id,
                    'community_id' => $communityA->id,
                    'visit_date' => now()->toDateString(),
                    'households_counted' => 220,
                ],
            ],
            [
                'draft_key' => 'draft-conflict-002',
                'community_id' => $communityB->id,
                'payload' => [
                    'state_id' => $kogi->id,
                    'lga_id' => $okene->id,
                    'community_id' => $communityB->id,
                    'visit_date' => now()->toDateString(),
                    'households_counted' => 999,
                ],
            ],
        ],
    ]);

    $response->assertOk()
        ->assertJsonPath('synced', 1)
        ->assertJsonCount(1, 'conflicts')
        ->assertJsonPath('conflicts.0.draft_key', 'draft-conflict-002');

    $cleanDraft = FieldDraft::withoutGlobalScope(TenantScope::class)->where('draft_key', 'draft-clean-001')->firstOrFail();
    $conflictDraft = FieldDraft::withoutGlobalScope(TenantScope::class)->where('draft_key', 'draft-conflict-002')->firstOrFail();

    expect($cleanDraft->sync_status)->toBe(DraftSyncStatus::Synced)
        ->and($conflictDraft->sync_status)->toBe(DraftSyncStatus::Conflict)
        ->and($conflictDraft->conflict_data)->not->toBeNull();

    // Verified visit was NOT overwritten
    expect($verifiedVisit->fresh()->households_counted)->toBe(500);
});
