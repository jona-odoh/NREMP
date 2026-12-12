<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('GET /api-docs returns 200 with all Partner API endpoints, scopes, rate limits, and privacy box', function () {
    $this->get('/api-docs')
        ->assertOk()
        ->assertSee('Partner API Documentation')
        ->assertSee('/api/v1/health')
        ->assertSee('/api/v1/communities')
        ->assertSee('/api/v1/assessments')
        ->assertSee('/api/v1/recommendations')
        ->assertSee('/api/v1/prioritisation')
        ->assertSee('/api/v1/states')
        ->assertSee('read:communities')
        ->assertSee('60 requests per minute')
        ->assertSee('2 decimal places');
});
