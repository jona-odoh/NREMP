<?php

use App\Mail\ContactFormSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('how it works page renders with 4 steps, timeline, and navbar links', function () {
    $response = $this->get('/how-it-works');

    $response->assertOk()
        ->assertSee('From no power to funded project in four steps')
        ->assertSee('Day 0')
        ->assertSee('Home')
        ->assertSee('How It Works')
        ->assertSee('Features')
        ->assertSee('Pricing')
        ->assertSee('API Docs')
        ->assertSee('Contact');
});

test('features page renders mixed alternating feature blocks and shared plan comparison table', function () {
    $response = $this->get('/features');

    $response->assertOk()
        ->assertSee('Everything a State needs to plan power')
        ->assertSee('Public Reporting')
        ->assertSee('National GIS')
        ->assertSee('Partner API')
        ->assertSee('Feature Availability by Plan');
});

test('contact page renders form and queues contact email on valid submission', function () {
    Mail::fake();

    $this->get('/contact')
        ->assertOk()
        ->assertSee('Talk to the REMP team');

    $response = $this->post('/contact', [
        'name' => 'Amina Ibrahim',
        'email' => 'amina@kogi.gov.ng',
        'organisation' => 'Kogi State Rural Electrification Agency',
        'state' => 'Kogi',
        'message' => 'We would like to schedule a walkthrough of the State Pro plan for our planning officers.',
        'consent' => '1',
    ]);

    $response->assertRedirect('/contact')
        ->assertSessionHas('contact_success');

    Mail::assertQueued(ContactFormSubmitted::class, function (ContactFormSubmitted $mail): bool {
        return $mail->senderEmail === 'amina@kogi.gov.ng'
            && $mail->senderName === 'Amina Ibrahim'
            && $mail->organisation === 'Kogi State Rural Electrification Agency';
    });
});

test('contact form fails validation when email is missing', function () {
    Mail::fake();

    $response = $this->from('/contact')->post('/contact', [
        'name' => 'Amina Ibrahim',
        'organisation' => 'Kogi State REA',
        'message' => 'Please reach out with more details about REMP onboarding.',
        'consent' => '1',
    ]);

    $response->assertRedirect('/contact')
        ->assertSessionHasErrors(['email']);

    Mail::assertNothingQueued();
});

test('contact form honeypot silently blocks bot submissions without queuing mail', function () {
    Mail::fake();

    $response = $this->post('/contact', [
        'name' => 'Spam Bot',
        'email' => 'bot@example.com',
        'organisation' => 'Bot Org',
        'message' => 'Automated submission that should be silently ignored by honeypot.',
        'website' => 'https://spam.example.com',
    ]);

    $response->assertRedirect('/contact')
        ->assertSessionHas('contact_success');

    Mail::assertNothingQueued();
});
