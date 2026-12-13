<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public pages include required landmarks, lang attribute, skip link, and exactly one H1 heading', function () {
    $pages = ['/', '/how-it-works', '/features', '/pricing', '/contact', '/terms', '/privacy', '/cookies', '/refund-policy'];

    foreach ($pages as $uri) {
        $html = (string) $this->get($uri)->assertOk()->getContent();

        expect($html)->toContain('<html lang="en"');
        expect($html)->toContain('Skip to content');
        expect($html)->toContain('<header');
        expect($html)->toContain('<main');
        expect($html)->toContain('<footer');
        expect($html)->toContain('aria-label="Primary navigation"');

        preg_match_all('/<h1\b/i', $html, $h1Matches);
        expect(count($h1Matches[0]))->toBe(1);
    }
});

test('contact form associates labels with every visible form control', function () {
    $html = (string) $this->get('/contact')->assertOk()->getContent();

    foreach (['contact_name', 'contact_email', 'contact_organisation', 'contact_state', 'contact_message', 'contact_consent'] as $fieldId) {
        expect($html)->toContain('for="'.$fieldId.'"');
        expect($html)->toContain('id="'.$fieldId.'"');
    }
});
