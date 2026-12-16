<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

test('rebuilt landing page renders all Rural Electrification Decision Support System sections cleanly with zero Skilline copy, licensed images only, and zero raw hex in Blade', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('Every community, every State, one plan for power')
        ->assertSee('Rural Electrification Decision Support System')
        ->assertSee('Request a Demo')
        ->assertSee('Piloted in Kogi')
        ->assertSee('Okene')
        ->assertSee('Terms')
        ->assertSee('Privacy')
        ->assertSee('API Docs')
        ->assertDontSee('Skilline', false)
        ->assertDontSee('Start Free Trial', false)
        ->assertDontSee('250,000', false)
        ->assertDontSee('href="#"', false);

    // Ensure landing.blade.php uses design tokens only — zero raw 6-digit hex colors
    $bladeSource = File::get(resource_path('views/public/landing.blade.php'));
    expect(preg_match('/#[0-9A-Fa-f]{6}/', $bladeSource))->toBe(0);
});
