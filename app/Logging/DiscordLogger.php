<?php

namespace App\Logging;

use App\Jobs\SendDiscordErrorWebhook;
use App\Models\User;
use App\Services\ErrorLogService;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;
use Throwable;

class DiscordLogger extends AbstractProcessingHandler
{
    private static bool $isHandling = false;

    public const RATE_LIMIT_PER_MIN = 10;

    public const RATE_COUNT_KEY = 'discord:errors:rate_count';

    public const RATE_SUMMARY_KEY = 'discord:errors:rate_summary_sent';

    public function __construct(
        private readonly string $webhookUrl,
        private readonly bool $enabled = true,
        private readonly ?string $mentionRoleId = null,
        int|string|Level $level = Level::Error,
        bool $bubble = true,
    ) {
        parent::__construct($level, $bubble);
    }

    protected function write(LogRecord $record): void
    {
        if (self::$isHandling) {
            return;
        }

        self::$isHandling = true;

        try {
            $service = app(ErrorLogService::class);
            $levelName = strtolower($record->level->getName());
            $env = (string) config('app.env', 'production');
            $exception = $record->context['exception'] ?? null;

            $file = null;
            $line = null;
            $trace = null;

            if ($exception instanceof Throwable) {
                $file = $this->relativePath($exception->getFile());
                $line = $exception->getLine();
                $trace = $service->redactString($exception->getTraceAsString());
            } elseif (isset($record->context['file']) && is_string($record->context['file'])) {
                $file = $this->relativePath($record->context['file']);
                $line = isset($record->context['line']) ? (int) $record->context['line'] : null;
            }

            $url = null;
            $method = null;
            $ip = null;
            $userAgent = null;
            if (! app()->runningInConsole() && app()->bound('request')) {
                try {
                    $request = request();
                    $url = $request->fullUrl();
                    $method = $request->method();
                    $ip = $request->ip();
                    $userAgent = $request->userAgent();
                } catch (Throwable) {
                    $url = null;
                }
            }

            $userId = null;
            $userLabel = 'Guest';
            try {
                /** @var User|null $authUser */
                $authUser = Auth::check() ? Auth::user() : null;
                if ($authUser !== null) {
                    $userId = $authUser->id;
                    $userLabel = "#{$authUser->id} ({$authUser->email})";
                }
            } catch (Throwable) {
                $userId = null;
            }

            $tenantId = null;
            $tenantSlug = 'platform';
            try {
                if (app()->bound(TenantContext::class)) {
                    $tenant = app(TenantContext::class)->get();
                    if ($tenant !== null) {
                        $tenantId = $tenant->id;
                        $tenantSlug = $tenant->slug;
                    }
                }
            } catch (Throwable) {
                $tenantId = null;
            }

            $redactedMessage = $service->redactString($record->message);

            // Persist redacted error log in DB (deduped in 1h). Skip if the exception
            // handler already persisted this exact throwable (prevents duplicate rows).
            $alreadyRecorded = $exception instanceof Throwable && $service->wasExceptionRecorded($exception);
            if (! $alreadyRecorded) {
                $service->logError([
                    'level' => $levelName,
                    'message' => $redactedMessage,
                    'file' => $file,
                    'line' => $line,
                    'url' => $url,
                    'method' => $method,
                    'user_id' => $userId,
                    'tenant_id' => $tenantId,
                    'ip' => $ip,
                    'user_agent' => $userAgent,
                    'context' => $record->context,
                    'stack_trace' => $trace,
                ]);
            }

            if (! $this->enabled || trim($this->webhookUrl) === '') {
                return;
            }

            $bypassRateLimit = (bool) ($record->context['bypass_rate_limit'] ?? false);

            // 5-minute deduplication by md5(message+file+line)
            $dedupeKey = 'discord:dedupe:'.md5($redactedMessage.'|'.($file ?? '').'|'.($line ?? ''));
            $occurrenceCount = (int) Cache::get($dedupeKey, 0) + 1;
            Cache::put($dedupeKey, $occurrenceCount, now()->addMinutes(5));

            // Send on first occurrence and every 10th repeat within the window
            if (! $bypassRateLimit && $occurrenceCount > 1 && $occurrenceCount % 10 !== 0) {
                return;
            }

            // Rate limit: max 10 Discord messages per minute; over that send 1 summary
            if (! $bypassRateLimit) {
                $currentCount = $this->incrementWindowCounter(self::RATE_COUNT_KEY, 60);

                if ($currentCount > self::RATE_LIMIT_PER_MIN) {
                    if (Cache::add(self::RATE_SUMMARY_KEY, 1, now()->addSeconds(60))) {
                        $overflow = $currentCount - self::RATE_LIMIT_PER_MIN;
                        $summaryPayload = [
                            'username' => 'Decision Support System Error Monitor',
                            'embeds' => [[
                                'title' => '🟠 [RATE LIMIT] Additional errors suppressed',
                                'description' => "{$overflow}+ more errors — see /super-admin/error-logs",
                                'color' => 16753920,
                                'footer' => ['text' => 'Decision Support System Error Monitor • View: /super-admin/error-logs'],
                                'timestamp' => now()->toIso8601String(),
                            ]],
                        ];
                        $this->dispatchPayload($summaryPayload);
                    }

                    return;
                }
            }

            $payload = $this->buildDiscordPayload(
                $redactedMessage,
                $levelName,
                $env,
                $file,
                $line,
                $url,
                $method,
                "{$userLabel} / {$tenantSlug}",
                $occurrenceCount,
            );

            $this->dispatchPayload($payload);
        } catch (Throwable) {
            // Silently swallow all failures inside logger
        } finally {
            self::$isHandling = false;
        }
    }

    private function incrementWindowCounter(string $key, int $ttlSeconds): int
    {
        if (! Cache::has($key)) {
            Cache::put($key, 1, now()->addSeconds($ttlSeconds));

            return 1;
        }

        $next = (int) Cache::get($key, 0) + 1;
        Cache::put($key, $next, now()->addSeconds($ttlSeconds));

        return $next;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function dispatchPayload(array $payload): void
    {
        $queueDriver = (string) config('queue.default', 'sync');

        if ($queueDriver === 'sync' || app()->runningUnitTests()) {
            SendDiscordErrorWebhook::dispatchSync($this->webhookUrl, $payload, 5);

            return;
        }

        try {
            SendDiscordErrorWebhook::dispatch($this->webhookUrl, $payload, 5)->afterResponse();
        } catch (Throwable) {
            SendDiscordErrorWebhook::dispatchSync($this->webhookUrl, $payload, 2);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDiscordPayload(
        string $message,
        string $levelName,
        string $env,
        ?string $file,
        ?int $line,
        ?string $url,
        ?string $method,
        string $userAndTenant,
        int $occurrenceCount,
    ): array {
        $icon = match ($levelName) {
            'emergency' => '⚫',
            'critical', 'alert' => '🟠',
            default => '🔴',
        };

        $color = match ($levelName) {
            'emergency' => 0,
            'critical', 'alert' => 16753920,
            default => 15158332,
        };

        $suffix = $occurrenceCount > 1 ? " (x{$occurrenceCount} occurred)" : '';
        $title = sprintf(
            '%s [%s] %s%s',
            $icon,
            strtoupper($levelName),
            Str::limit($message, 200, '...'),
            $suffix,
        );

        $fileLine = $file !== null
            ? ($line !== null ? "`{$file}:{$line}`" : "`{$file}`")
            : 'N/A';

        $urlValue = $url !== null
            ? ($method ? "{$method} " : '').Str::limit($url, 250, '...')
            : 'Console / Queue';

        $fields = [
            ['name' => 'App', 'value' => "Rural Electrification Decision Support System ({$env})", 'inline' => true],
            ['name' => 'Level', 'value' => strtoupper($levelName), 'inline' => true],
            ['name' => 'Time', 'value' => now()->timezone('Africa/Lagos')->format('Y-m-d H:i:s').' WAT', 'inline' => true],
            ['name' => 'Message', 'value' => Str::limit($message, 500, '...'), 'inline' => false],
            ['name' => 'File:Line', 'value' => $fileLine, 'inline' => false],
            ['name' => 'URL', 'value' => $urlValue, 'inline' => false],
            ['name' => 'User', 'value' => $userAndTenant, 'inline' => false],
        ];

        $payload = [
            'username' => 'Decision Support System Error Monitor',
            'embeds' => [[
                'title' => $title,
                'color' => $color,
                'fields' => $fields,
                'footer' => ['text' => 'Decision Support System Error Monitor • View: /super-admin/error-logs'],
                'timestamp' => now()->toIso8601String(),
            ]],
        ];

        if (
            $this->mentionRoleId !== null
            && trim($this->mentionRoleId) !== ''
            && in_array($levelName, ['critical', 'alert', 'emergency'], true)
        ) {
            $payload['content'] = '<@&'.trim($this->mentionRoleId).'>';
        }

        return $payload;
    }

    private function relativePath(string $fullPath): string
    {
        $base = base_path();
        $normalizedFull = str_replace('\\', '/', $fullPath);
        $normalizedBase = rtrim(str_replace('\\', '/', $base), '/').'/';

        if (str_starts_with($normalizedFull, $normalizedBase)) {
            return substr($normalizedFull, strlen($normalizedBase));
        }

        return $normalizedFull;
    }
}
