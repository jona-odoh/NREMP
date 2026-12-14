<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class TestDiscordErrorCommand extends Command
{
    protected $signature = 'remp:test-discord-error';

    protected $description = 'Triggers a test exception, logs it to error_logs, and sends 1 test alert to Discord.';

    public function handle(): int
    {
        $webhookUrl = (string) config('logging.channels.discord.webhook_url', '');
        $exception = new RuntimeException('REMP Discord test — if you see this, it works');

        Log::error('REMP Discord test — if you see this, it works', [
            'exception' => $exception,
            'bypass_rate_limit' => true,
            'source' => 'artisan:remp:test-discord-error',
        ]);

        if (trim($webhookUrl) === '') {
            $this->warn('Logged to error_logs, but DISCORD_ERRORS_WEBHOOK_URL is not configured.');

            return self::SUCCESS;
        }

        $this->info('Test error logged and dispatched to Discord webhook.');

        return self::SUCCESS;
    }
}
