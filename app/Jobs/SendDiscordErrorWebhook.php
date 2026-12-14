<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SendDiscordErrorWebhook implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly string $webhookUrl,
        public readonly array $payload,
        public readonly int $timeoutSeconds = 5,
    ) {}

    public function handle(): void
    {
        if (trim($this->webhookUrl) === '') {
            return;
        }

        try {
            $request = Http::timeout($this->timeoutSeconds);

            $options = $this->resolveTlsOptions();
            if ($options !== []) {
                $request = $request->withOptions($options);
            }

            $response = $request->post($this->webhookUrl, $this->payload);
            if (! $response->successful()) {
                Log::channel('single')->warning('Discord webhook returned non-2xx status.', [
                    'status' => $response->status(),
                ]);
            }
        } catch (Throwable $e) {
            // Log to file only (with webhook URL redacted) — never throw or retry
            $safeMessage = Str::replace($this->webhookUrl, '[REDACTED_WEBHOOK_URL]', $e->getMessage());
            Log::channel('single')->warning('Discord webhook dispatch failed: '.$safeMessage);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveTlsOptions(): array
    {
        if (ini_get('curl.cainfo') || ini_get('openssl.cafile')) {
            return [];
        }

        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            return [
                'curl' => [
                    CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA,
                ],
            ];
        }

        $candidates = [
            'C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt',
            'C:/Program Files/Git/usr/ssl/certs/ca-bundle.crt',
            'C:/xampp/php/extras/ssl/cacert.pem',
            'C:/xampp/apache/bin/curl-ca-bundle.crt',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return ['verify' => $path];
            }
        }

        return [];
    }
}
