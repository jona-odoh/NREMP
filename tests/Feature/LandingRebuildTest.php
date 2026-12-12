<?php

use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

test('rebuilt landing page renders all REMP sections cleanly with zero Skilline copy, zero external images, and zero raw hex in Blade', function () {
    app(SubscriptionService::class)->seedDefaultPlans();

    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('Every community. Every State.')
        ->assertSee('Start Free Trial')
        ->assertSee('Piloted in Kogi')
        ->assertSee('Okene')
        ->assertSee('500,000')
        ->assertSee('Do I need a card for the trial?')
        ->assertSee('Pricing')
        ->assertSee('Terms')
        ->assertSee('Privacy')
        ->assertSee('API Docs')
        ->assertDontSee('Skilline', false)
        ->assertDontSee('skil', false)
        ->assertDontSee('mhaecal', false)
        ->assertDontSee('Student', false)
        ->assertDontSee('Teacher', false)
        ->assertDontSee('<img', false)
        ->assertDontSee('href="#"', false);

    // Ensure landing.blade.php uses design tokens only — zero raw 6-digit hex colors
    $bladeSource = File::get(resource_path('views/public/landing.blade.php'));
    expect(preg_match('/#[0-9A-Fa-f]{6}/', $bladeSource))->toBe(0);
});
