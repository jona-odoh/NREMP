<?php

use App\Enums\ReportSource;
use App\Enums\ReportStatus;
use App\Models\Lga;
use App\Models\PublicReport;
use App\Models\State;
use App\Models\Tenant;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Database\Seeders\StateSeeder;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    Queue::fake();
    config()->set('services.sms.webhook_token', 'test-sms-secret');
    $this->seed(StateSeeder::class);
    app(TenantContext::class)->clear();
});

it('creates a public report with source sms for a valid inbound SMS and rejects invalid format or token', function (): void {
    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $kogiTenant = Tenant::factory()->create(['slug' => 'kogi', 'state_id' => $kogi->id]);
    $kogi->update(['tenant_id' => $kogiTenant->id]);

    Lga::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => $kogiTenant->id,
        'state_id' => $kogi->id,
        'name' => 'Okene',
        'slug' => 'okene',
    ]);

    // Missing token -> 401
    $this->postJson('/api/v1/sms/inbound', [
        'from' => '+2348031234567',
        'message' => 'POWER Kogi Okene Abuga No No transformer in our village',
    ])->assertUnauthorized();

    // Valid SMS -> 201
    $response = $this->withHeader('X-SMS-Token', 'test-sms-secret')
        ->postJson('/api/v1/sms/inbound', [
            'from' => '+2348031234567',
            'message' => 'POWER Kogi Okene Abuga No No transformer in our village',
        ]);

    $response->assertCreated()
        ->assertJsonPath('success', true);

    $trackingCode = $response->json('tracking_code');
    expect($trackingCode)->toStartWith('NG-KG-');

    $report = PublicReport::withoutGlobalScope(TenantScope::class)
        ->where('tracking_code', $trackingCode)
        ->firstOrFail();

    expect($report->source)->toBe(ReportSource::Sms)
        ->and($report->status)->toBe(ReportStatus::Pending)
        ->and($report->reporter_phone)->toBe('+2348031234567')
        ->and($report->has_electricity)->toBeFalse();

    // Invalid SMS -> 422 without crashing
    $this->withHeader('X-SMS-Token', 'test-sms-secret')
        ->postJson('/api/v1/sms/inbound', [
            'from' => '+2348031234567',
            'message' => 'HELLO random text without format',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('tracking_code', null);
});
