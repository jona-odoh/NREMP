<?php

use App\Enums\PrioritisationStatus;
use App\Enums\TenantType;
use App\Models\Community;
use App\Models\Lga;
use App\Models\PrioritisationRun;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('Partner API enforces Sanctum auth, scopes, tenant isolation, and published-only prioritisation', function () {
    $this->getJson('/api/v1/health')->assertOk()->assertJson(['status' => 'ok', 'version' => 'v2.0']);
    $this->getJson('/api/v1/communities')->assertUnauthorized();

    $kogi = State::factory()->create(['code' => 'KG', 'name' => 'Kogi']);
    $niger = State::factory()->create(['code' => 'NG', 'name' => 'Niger']);
    $kogiTenant = Tenant::factory()->create(['state_id' => $kogi->id, 'slug' => 'kogi', 'tenant_type' => TenantType::State]);
    $nigerTenant = Tenant::factory()->create(['state_id' => $niger->id, 'slug' => 'niger', 'tenant_type' => TenantType::State]);

    $lgaK = Lga::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    $wardK = Ward::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $lgaK->id]);
    Community::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $lgaK->id, 'ward_id' => $wardK->id,
        'name' => 'Kogi Village', 'latitude' => 7.554321, 'longitude' => 6.234567,
    ]);

    $lgaN = Lga::factory()->create(['tenant_id' => $nigerTenant->id, 'state_id' => $niger->id]);
    $wardN = Ward::factory()->create(['tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'lga_id' => $lgaN->id]);
    Community::factory()->create([
        'tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'lga_id' => $lgaN->id, 'ward_id' => $wardN->id,
        'name' => 'Niger Village', 'latitude' => 9.612345, 'longitude' => 6.556789,
    ]);

    $kogiUser = User::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    $kogiToken = $kogiUser->createToken('Kogi Read', ['read:communities', 'read:prioritisation'])->plainTextToken;

    $this->withToken($kogiToken)
        ->getJson('/api/v1/communities')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Kogi Village')
        ->assertJsonStructure(['data', 'meta' => ['current_page', 'per_page', 'total']]);

    $this->withToken($kogiToken)
        ->getJson('/api/v1/assessments')
        ->assertForbidden();

    $draftRun = PrioritisationRun::factory()->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'created_by' => $kogiUser->id,
        'status' => PrioritisationStatus::Draft,
    ]);
    $this->withToken($kogiToken)
        ->getJson("/api/v1/prioritisation?run_id={$draftRun->id}")
        ->assertForbidden();
});

test('Partner token sees anonymised cross-state communities with 2-decimal coordinates and fails after revocation', function () {
    $kogi = State::factory()->create(['code' => 'KG', 'name' => 'Kogi']);
    $niger = State::factory()->create(['code' => 'NG', 'name' => 'Niger']);
    $kogiTenant = Tenant::factory()->create(['state_id' => $kogi->id, 'slug' => 'kogi', 'tenant_type' => TenantType::State]);
    $nigerTenant = Tenant::factory()->create(['state_id' => $niger->id, 'slug' => 'niger', 'tenant_type' => TenantType::State]);
    $partnerTenant = Tenant::factory()->create(['state_id' => null, 'slug' => 'partner-ngo', 'tenant_type' => TenantType::Partner]);

    $lgaK = Lga::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id]);
    $wardK = Ward::factory()->create(['tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $lgaK->id]);
    Community::factory()->create([
        'tenant_id' => $kogiTenant->id, 'state_id' => $kogi->id, 'lga_id' => $lgaK->id, 'ward_id' => $wardK->id,
        'name' => 'Kogi Village', 'latitude' => 7.554321, 'longitude' => 6.234567,
    ]);

    $lgaN = Lga::factory()->create(['tenant_id' => $nigerTenant->id, 'state_id' => $niger->id]);
    $wardN = Ward::factory()->create(['tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'lga_id' => $lgaN->id]);
    Community::factory()->create([
        'tenant_id' => $nigerTenant->id, 'state_id' => $niger->id, 'lga_id' => $lgaN->id, 'ward_id' => $wardN->id,
        'name' => 'Niger Village', 'latitude' => 9.612345, 'longitude' => 6.556789,
    ]);

    $partnerUser = User::factory()->create(['tenant_id' => $partnerTenant->id, 'state_id' => null]);
    $partnerTokenObj = $partnerUser->createToken('Partner Pipeline', ['read:communities']);
    $partnerToken = $partnerTokenObj->plainTextToken;

    $partnerResp = $this->withToken($partnerToken)
        ->getJson('/api/v1/communities')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $first = $partnerResp->json('data.0');
    expect($first['latitude'])->toBe(7.55)
        ->and($first['longitude'])->toBe(6.23)
        ->and($first)->not->toHaveKey('reporter_name')
        ->and($first)->not->toHaveKey('reporter_phone');

    $partnerTokenObj->accessToken->delete();
    app('auth')->forgetGuards();

    $this->withToken($partnerToken)
        ->getJson('/api/v1/communities')
        ->assertUnauthorized();
});
