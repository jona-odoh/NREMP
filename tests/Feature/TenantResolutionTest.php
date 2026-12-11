<?php

use App\Models\State;
use App\Models\Tenant;
use App\Services\TenantContext;
use Database\Seeders\StateSeeder;

beforeEach(function (): void {
    $this->seed(StateSeeder::class);
    app(TenantContext::class)->clear();
});

it('resolves both subdomain and path URLs to the same tenant', function (): void {
    $kogiState = State::query()->where('code', 'KG')->firstOrFail();
    $tenant = Tenant::factory()->create([
        'name' => 'Kogi State Rural Electrification Agency',
        'slug' => 'kogi',
        'state_id' => $kogiState->id,
        'domain' => 'kogi.remp.com.ng',
    ]);

    // 1. Subdomain resolution: kogi.remp.com.ng
    $subdomainResponse = $this->get('http://kogi.remp.com.ng/');
    $subdomainResponse->assertOk();
    $subdomainResponse->assertSee('Kogi State Rural Electrification Agency');
    $subdomainTenantId = app(TenantContext::class)->id();

    expect($subdomainTenantId)->toBe($tenant->id);
    expect(session('tenant_id'))->toBe($tenant->id);

    // Reset context between requests
    app(TenantContext::class)->clear();

    // 2. Path resolution: remp.com.ng/kogi
    $pathResponse = $this->get('http://remp.com.ng/kogi');
    $pathResponse->assertOk();
    $pathResponse->assertSee('Kogi State Rural Electrification Agency');
    $pathTenantId = app(TenantContext::class)->id();

    expect($pathTenantId)->toBe($tenant->id);
    expect($pathTenantId)->toBe($subdomainTenantId);
    expect(session('tenant_slug'))->toBe('kogi');
});

it('renders the federal public landing when no tenant is present', function (): void {
    $response = $this->get('http://remp.com.ng/');

    $response->assertOk();
    $response->assertSee('National Rural Electrification Needs Assessment');
    expect(app(TenantContext::class)->get())->toBeNull();
});

it('returns 404 for an unknown tenant slug', function (): void {
    $this->get('http://remp.com.ng/nonexistent-state')->assertNotFound();
    $this->get('http://nonexistent.remp.com.ng/')->assertNotFound();
});
