<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('legal pages /terms, /privacy, and /cookies return 200 with real content and footer links', function () {
    $this->get('/terms')
        ->assertOk()
        ->assertSee('Terms of Service')
        ->assertSee('For billing enquiries, contact us via')
        ->assertDontSee('negotiate')
        ->assertSee('/privacy')
        ->assertSee('/cookies');

    $this->get('/privacy')
        ->assertOk()
        ->assertSee('Privacy Policy')
        ->assertSee('What We Never Share')
        ->assertSee('anonymised');

    $this->get('/cookies')
        ->assertOk()
        ->assertSee('Cookie Policy')
        ->assertSee('Essential Cookies');
});
