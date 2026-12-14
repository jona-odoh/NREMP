<?php

use App\Models\ErrorLog;
use App\Scopes\TenantScope;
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

test('redaction strips short sk_live keys and Authorization Bearer tokens from Discord payload and DB row', function () {
    Config::set('logging.channels.discord.webhook_url', 'https://discord.com/api/webhooks/123/redact');
    Config::set('logging.channels.discord.enabled', true);
    Http::fake(['discord.com/*' => Http::response([], 204)]);

    Log::channel('discord')->error('test password=secret123 sk_live_abc Authorization: Bearer xyz');

    Http::assertSent(function (Request $request): bool {
        $body = (string) json_encode($request->data());

        return ! str_contains($body, 'secret123')
            && ! str_contains($body, 'sk_live_abc')
            && ! str_contains($body, 'Bearer xyz');
    });

    $row = ErrorLog::withoutGlobalScope(TenantScope::class)->latest('id')->firstOrFail();
    $stored = $row->message.json_encode($row->context);
    expect($stored)->not->toContain('secret123')
        ->and($stored)->not->toContain('sk_live_abc')
        ->and($stored)->not->toContain('Bearer xyz');
});

test('same error 3 times creates 1 DB row with occurrence_count 3 and sends 1 Discord message', function () {
    Config::set('logging.channels.discord.webhook_url', 'https://discord.com/api/webhooks/123/dedupe');
    Config::set('logging.channels.discord.enabled', true);
    Http::fake(['discord.com/*' => Http::response([], 204)]);

    for ($i = 0; $i < 3; $i++) {
        Log::channel('discord')->error('Repeated dedupe verification error', ['file' => 'app/Services/X.php', 'line' => 10]);
    }

    Http::assertSentCount(1);
    $rows = ErrorLog::withoutGlobalScope(TenantScope::class)->get();
    expect($rows)->toHaveCount(1)
        ->and($rows->first()->occurrence_count)->toBe(3);
});

test('reported exception creates exactly 1 DB row (no double-recording between handler and log channel)', function () {
    Config::set('logging.channels.discord.webhook_url', 'https://discord.com/api/webhooks/123/report');
    Config::set('logging.channels.stack.channels', ['single', 'discord']);
    Http::fake(['discord.com/*' => Http::response([], 204)]);

    report(new RuntimeException('Single-row exception verification'));

    $rows = ErrorLog::withoutGlobalScope(TenantScope::class)->get();
    expect($rows)->toHaveCount(1)
        ->and($rows->first()->occurrence_count)->toBe(1);
    Http::assertSentCount(1);
});
