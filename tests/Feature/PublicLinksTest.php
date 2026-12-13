<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('all public pages return 200 and contain zero dead placeholder href="#" links', function () {
    $publicRoutes = [
        '/',
        '/how-it-works',
        '/features',
        '/blog',
        '/pricing',
        '/api-docs',
        '/contact',
        '/terms',
        '/privacy',
        '/cookies',
        '/refund-policy',
        '/report',
        '/track',
        '/register-tenant',
    ];

    foreach ($publicRoutes as $uri) {
        $response = $this->get($uri)->assertOk();
        expect($response->getContent())->not->toContain('href="#"');
    }
});
