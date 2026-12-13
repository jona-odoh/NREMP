<?php

use App\Mail\ContactFormSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('contact form requires consent checkbox before queuing message', function () {
    Mail::fake();

    $response = $this->from('/contact')->post('/contact', [
        'name' => 'Sadiq Bello',
        'email' => 'sadiq@niger.gov.ng',
        'organisation' => 'Niger State Energy Desk',
        'message' => 'Requesting onboarding information for our State workspace.',
    ]);

    $response->assertRedirect('/contact')
        ->assertSessionHasErrors(['consent']);

    Mail::assertNothingQueued();
});

test('contact form queues ContactFormSubmitted when valid payload and consent are submitted', function () {
    Mail::fake();

    $response = $this->post('/contact', [
        'name' => 'Sadiq Bello',
        'email' => 'sadiq@niger.gov.ng',
        'organisation' => 'Niger State Energy Desk',
        'state' => 'Niger',
        'message' => 'Requesting onboarding information for our State workspace.',
        'consent' => '1',
    ]);

    $response->assertRedirect('/contact')
        ->assertSessionHas('contact_success');

    Mail::assertQueued(ContactFormSubmitted::class);
});
