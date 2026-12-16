<?php

namespace App\Services;

use App\Jobs\SendDiscordErrorWebhook;
use App\Models\ErrorLog;
use App\Models\User;
use App\Scopes\TenantScope;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;
use WeakMap;

class ErrorLogService
{
    public const CACHE_STATS_KEY = 'superadmin:error_logs:stats';

    /** @var WeakMap<Throwable, true>|null */
    private static ?WeakMap $recordedExceptions = null;

    /**
     * Marks an exception as already persisted by the exception handler so the
     * Discord log channel does not create a second DB row for the same throwable.
     */
    public function markExceptionRecorded(Throwable $e): void
    {
        self::$recordedExceptions ??= new WeakMap;
        self::$recordedExceptions[$e] = true;
    }

    public function wasExceptionRecorded(Throwable $e): bool
    {
        return self::$recordedExceptions !== null && isset(self::$recordedExceptions[$e]);
    }

    public function relativePath(string $fullPath): string
    {
        $normalizedFull = str_replace('\\', '/', $fullPath);
        $normalizedBase = rtrim(str_replace('\\', '/', base_path()), '/').'/';

        return str_starts_with($normalizedFull, $normalizedBase)
            ? substr($normalizedFull, strlen($normalizedBase))
            : $normalizedFull;
    }

    /** @var list<string> */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'token',
        'secret',
        'api_key',
        'authorization',
        'cookie',
        'webhook_url',
        'paystack_secret_key',
        'bvn',
        'nin',
        'card_number',
        'cvv',
    ];

    /**
     * Logs an error with 1-hour deduplication by md5(message+file+line+url).
     *
     * @param  array<string, mixed>  $data
     */
    public function logError(array $data): ?ErrorLog
    {
        try {
            if (! Schema::hasTable('error_logs')) {
                return null;
            }

            $message = $this->redactString((string) ($data['message'] ?? 'Unknown error'));
            $file = isset($data['file']) && $data['file'] !== '' ? Str::limit($this->relativePath((string) $data['file']), 500, '') : null;
            $line = isset($data['line']) ? (int) $data['line'] : null;
            $url = isset($data['url']) && $data['url'] !== '' ? Str::limit($this->redactString((string) $data['url']), 500, '') : null;
            $fingerprint = md5($message.'|'.($file ?? '').'|'.($line ?? '').'|'.($url ?? ''));

            $existing = ErrorLog::withoutGlobalScope(TenantScope::class)
                ->where('fingerprint', $fingerprint)
                ->where('last_seen_at', '>=', now()->subHour())
                ->latest('id')
                ->first();

            if ($existing !== null) {
                $existing->increment('occurrence_count');
                $existing->forceFill([
                    'last_seen_at' => now(),
                    'discord_message_id' => $data['discord_message_id'] ?? $existing->discord_message_id,
                ])->save();

                Cache::forget(self::CACHE_STATS_KEY);

                return $existing->fresh();
            }

            $now = now();
            $log = ErrorLog::withoutGlobalScope(TenantScope::class)->create([
                'level' => strtolower((string) ($data['level'] ?? 'error')),
                'fingerprint' => $fingerprint,
                'message' => $message,
                'file' => $file,
                'line' => $line,
                'url' => $url,
                'method' => isset($data['method']) ? Str::limit((string) $data['method'], 16, '') : null,
                'user_id' => $data['user_id'] ?? null,
                'tenant_id' => $data['tenant_id'] ?? null,
                'ip' => isset($data['ip']) ? Str::limit((string) $data['ip'], 45, '') : null,
                'user_agent' => isset($data['user_agent']) ? Str::limit((string) $data['user_agent'], 500, '') : null,
                'context' => isset($data['context']) && is_array($data['context']) ? $this->redactArray($data['context']) : null,
                'stack_trace' => isset($data['stack_trace']) && $data['stack_trace'] !== ''
                    ? Str::limit($this->redactString((string) $data['stack_trace']), 5000, '...')
                    : null,
                'occurrence_count' => 1,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
                'is_resolved' => false,
                'discord_message_id' => $data['discord_message_id'] ?? null,
            ]);

            Cache::forget(self::CACHE_STATS_KEY);

            return $log;
        } catch (Throwable) {
            return null;
        }
    }

    public function resolveLog(int $id, User $user): ErrorLog
    {
        $log = ErrorLog::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $log->forceFill([
            'is_resolved' => true,
            'resolved_by' => $user->id,
            'resolved_at' => now(),
        ])->save();

        Cache::forget(self::CACHE_STATS_KEY);

        return $log;
    }

    public function clearOldLogs(): int
    {
        $deleted = ErrorLog::withoutGlobalScope(TenantScope::class)
            ->where('is_resolved', true)
            ->where('resolved_at', '<', now()->subDays(90))
            ->delete();

        Cache::forget(self::CACHE_STATS_KEY);

        return $deleted;
    }

    public function deleteLog(int $id): void
    {
        ErrorLog::withoutGlobalScope(TenantScope::class)->where('id', $id)->delete();
        Cache::forget(self::CACHE_STATS_KEY);
    }

    /**
     * @return array{total_today: int, unresolved: int, critical: int, resolved_week: int}
     */
    public function getCachedStats(): array
    {
        try {
            if (! Schema::hasTable('error_logs')) {
                return ['total_today' => 0, 'unresolved' => 0, 'critical' => 0, 'resolved_week' => 0];
            }

            /** @var array{total_today: int, unresolved: int, critical: int, resolved_week: int} */
            return Cache::remember(self::CACHE_STATS_KEY, now()->addSeconds(60), static function (): array {
                $base = ErrorLog::withoutGlobalScope(TenantScope::class);

                return [
                    'total_today' => (clone $base)->where('last_seen_at', '>=', now()->startOfDay())->count(),
                    'unresolved' => (clone $base)->where('is_resolved', false)->count(),
                    'critical' => (clone $base)->whereIn('level', ['critical', 'alert', 'emergency'])->where('is_resolved', false)->count(),
                    'resolved_week' => (clone $base)->where('is_resolved', true)->where('resolved_at', '>=', now()->subDays(7))->count(),
                ];
            });
        } catch (Throwable) {
            return ['total_today' => 0, 'unresolved' => 0, 'critical' => 0, 'resolved_week' => 0];
        }
    }

    public function resendToDiscord(ErrorLog $log): bool
    {
        $webhookUrl = (string) config('logging.channels.discord.webhook_url', '');
        if (trim($webhookUrl) === '') {
            return false;
        }

        $env = (string) config('app.env', 'production');
        $levelName = strtolower($log->level);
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

        $payload = [
            'username' => 'Decision Support System Error Monitor',
            'embeds' => [[
                'title' => sprintf('%s [%s] %s', $icon, strtoupper($levelName), Str::limit($log->message, 200, '...')),
                'color' => $color,
                'fields' => [
                    ['name' => 'App', 'value' => "Rural Electrification Decision Support System ({$env})", 'inline' => true],
                    ['name' => 'Level', 'value' => strtoupper($levelName), 'inline' => true],
                    ['name' => 'Occurrences', 'value' => "x{$log->occurrence_count} occurred", 'inline' => true],
                    ['name' => 'Message', 'value' => Str::limit($log->message, 500, '...'), 'inline' => false],
                    ['name' => 'File:Line', 'value' => $log->file ? "`{$log->file}:{$log->line}`" : 'N/A', 'inline' => false],
                    ['name' => 'URL', 'value' => $log->url ? ($log->method ? "{$log->method} " : '').$log->url : 'Console / Queue', 'inline' => false],
                    ['name' => 'Time', 'value' => now()->timezone('Africa/Lagos')->format('Y-m-d H:i:s').' WAT', 'inline' => true],
                ],
                'footer' => ['text' => 'Decision Support System Error Monitor • View: /super-admin/error-logs'],
                'timestamp' => now()->toIso8601String(),
            ]],
        ];

        SendDiscordErrorWebhook::dispatchSync($webhookUrl, $payload);

        return true;
    }

    public function redactString(string $text): string
    {
        // Redact Paystack live/test keys
        $text = (string) preg_replace('/\b(sk|pk)_(live|test)_[A-Za-z0-9]+/', '[REDACTED_KEY]', $text);
        // Redact Bearer / Authorization headers
        $text = (string) preg_replace('/(Authorization\s*[:=]\s*Bearer\s+)[A-Za-z0-9\-\._~\+\/]+=*/i', '$1[REDACTED]', $text);
        $text = (string) preg_replace('/\bBearer\s+[A-Za-z0-9\-\._~\+\/]{12,}=*/i', 'Bearer [REDACTED]', $text);
        // Redact password/token/secret key=value pairs
        $text = (string) preg_replace('/((?:password|passwd|pwd|token|secret|api_key|bvn|nin)\s*[:=]\s*["\']?)[^\s&"\',;}]+/i', '$1[REDACTED]', $text);
        // Redact 13-19 digit card numbers
        $text = (string) preg_replace('/\b(?:\d[ -]*?){13,19}\b/', '[REDACTED_CARD]', $text);

        // Redact sensitive configured secrets if non-empty
        $appSecrets = array_filter([
            (string) config('app.key', ''),
            (string) config('services.paystack.secret_key', ''),
            (string) config('logging.channels.discord.webhook_url', ''),
        ], static fn (string $v): bool => strlen($v) >= 8);

        foreach ($appSecrets as $secret) {
            $text = Str::replace($secret, '[REDACTED_ENV]', $text);
        }

        return $text;
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function redactArray(array $context): array
    {
        $clean = [];

        foreach ($context as $key => $value) {
            $lower = strtolower((string) $key);
            if ($key === 'exception' || $key === 'bypass_rate_limit') {
                continue;
            }

            $isSensitive = false;
            foreach (self::SENSITIVE_KEYS as $sensitive) {
                if (str_contains($lower, $sensitive)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $clean[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $clean[$key] = $this->redactArray($value);
            } elseif (is_string($value)) {
                $clean[$key] = $this->redactString($value);
            } elseif (is_scalar($value) || $value === null) {
                $clean[$key] = $value;
            } else {
                $clean[$key] = get_debug_type($value);
            }
        }

        return $clean;
    }
}
