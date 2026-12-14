<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

test('15 distinct errors in 1 minute send max 10 Discord messages plus 1 rate-limit summary', function () {
    Cache::flush();
    Log::forgetChannel('discord');

    $webhook = 'https://discord.com/api/webhooks/123456789/ratelimit-test';
    Config::set('logging.channels.discord.webhook_url', $webhook);
    Config::set('logging.channels.discord.enabled', true);

    Http::fake([
        'discord.com/*' => Http::response(['id' => 'ok'], 200),
    ]);

    for ($i = 1; $i <= 15; $i++) {
        Log::channel('discord')->error("Unique error burst number {$i}", [
            'file' => "app/Services/BurstService{$i}.php",
            'line' => $i,
        ]);
    }

    // 10 individual embeds + 1 summary = 11 total POST requests
    Http::assertSentCount(11);
});
