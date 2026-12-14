<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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
            $response = Http::timeout($this->timeoutSeconds)->post($this->webhookUrl, $this->payload);
            if (! $response->successful()) {
                Log::channel('single')->warning('Discord webhook returned non-2xx status.', [
                    'status' => $response->status(),
                ]);
            }
        } catch (Throwable $e) {
            // Log to file only — never throw or retry to avoid infinite loops
            Log::channel('single')->warning('Discord webhook dispatch failed: '.$e->getMessage());
        }
    }
}
