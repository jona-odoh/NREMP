<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    Log::forgetChannel('discord');
    Log::forgetChannel('stack');
});

test('Log::error sends 1 Discord POST with embed and redacts password, token, and sk_live secrets', function () {
    $webhook = 'https://discord.com/api/webhooks/123456789/test-secret-token';
    Config::set('logging.channels.discord.webhook_url', $webhook);
    Config::set('logging.channels.discord.enabled', true);

    Http::fake([
        'discord.com/*' => Http::response(['id' => 'msg_1'], 200),
    ]);

    Log::channel('discord')->error('Payment failed with password=SuperSecret123 token=abc999 sk_live_abcdef12345678', [
        'file' => 'app/Services/PaymentService.php',
        'line' => 88,
    ]);

    Http::assertSentCount(1);
    Http::assertSent(function (Request $request) use ($webhook): bool {
        $body = json_encode($request->data());

        return $request->url() === $webhook
            && isset($request->data()['embeds'][0]['title'])
            && str_contains((string) $request->data()['embeds'][0]['title'], '[ERROR]')
            && str_contains((string) $body, 'PaymentService.php:88')
            && ! str_contains((string) $body, 'SuperSecret123')
            && ! str_contains((string) $body, 'abc999')
            && ! str_contains((string) $body, 'sk_live_abcdef12345678');
    });
});

test('Log::info and Log::warning do not post to Discord', function () {
    Config::set('logging.channels.discord.webhook_url', 'https://discord.com/api/webhooks/123/test');
    Config::set('logging.channels.discord.enabled', true);

    Http::fake();

    Log::channel('discord')->info('Normal login event');
    Log::channel('discord')->warning('Minor validation warning');

    Http::assertNothingSent();
});

test('DiscordLogger does not throw when webhook URL is empty or Discord returns 500', function () {
    // Empty URL -> silent no-op
    Config::set('logging.channels.discord.webhook_url', '');
    Config::set('logging.channels.discord.enabled', true);
    Http::fake();

    Log::channel('discord')->error('Error with empty webhook URL');
    Http::assertNothingSent();

    // Discord 500 -> swallowed without throwing
    Log::forgetChannel('discord');
    Config::set('logging.channels.discord.webhook_url', 'https://discord.com/api/webhooks/123/failing');
    Http::fake([
        'discord.com/*' => Http::response(['message' => 'Internal Server Error'], 500),
    ]);

    expect(fn () => Log::channel('discord')->error('Error when Discord returns 500'))->not->toThrow(Throwable::class);
    Http::assertSentCount(1);
});
