<?php

use App\Mail\ContactFormSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('how it works page renders with Collect, Verify, Assess, Decide steps and navbar links', function () {
    $response = $this->get('/how-it-works');

    $response->assertOk()
        ->assertSee('From field survey to funded project in four steps')
        ->assertSee('Collect')
        ->assertSee('Verify')
        ->assertSee('Assess')
        ->assertSee('Decide')
        ->assertSee('Day 0')
        ->assertSee('Home')
        ->assertSee('How It Works')
        ->assertSee('Features')
        ->assertSee('API Docs')
        ->assertSee('Contact');
});

test('features page renders mixed alternating feature blocks without pricing plan comparison', function () {
    $response = $this->get('/features');

    $response->assertOk()
        ->assertSee('Everything a State needs to plan power')
        ->assertSee('Field Data Collection')
        ->assertSee('National GIS')
        ->assertSee('Partner API')
        ->assertDontSee('Feature Availability by Plan');
});

test('contact page renders plain contact form without negotiation copy and queues contact email on valid submission', function () {
    Mail::fake();

    $this->get('/contact')
        ->assertOk()
        ->assertSee('Talk to our team')
        ->assertDontSee('We negotiate per client')
        ->assertDontSee('Negotiated Proposals');

    $response = $this->post('/contact', [
        'name' => 'Amina Ibrahim',
        'email' => 'amina@kogi.gov.ng',
        'organisation' => 'Kogi State Rural Electrification Agency',
        'state' => 'Kogi',
        'message' => 'We would like to schedule a walkthrough for our planning officers.',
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
        'message' => 'Please reach out with more details about onboarding.',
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
