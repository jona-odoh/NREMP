<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('GET /health returns 200 with ok status and v2.0 version', function () {
    $this->getJson('/health')
        ->assertOk()
        ->assertJson([
            'status' => 'ok',
            'db' => 'ok',
            'cache' => 'ok',
            'queue' => 'ok',
            'version' => 'v2.0',
        ]);
});
