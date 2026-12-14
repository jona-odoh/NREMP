<?php

namespace App\Logging;

use Monolog\Level;
use Monolog\Logger;

class CreateDiscordLogger
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __invoke(array $config): Logger
    {
        $webhookUrl = (string) ($config['webhook_url'] ?? '');
        $enabled = (bool) ($config['enabled'] ?? true);
        $mentionRoleId = isset($config['mention_role_id']) && is_string($config['mention_role_id'])
            ? $config['mention_role_id']
            : null;
        $level = isset($config['level']) && (is_string($config['level']) || is_int($config['level']) || $config['level'] instanceof Level)
            ? $config['level']
            : Level::Error;

        $handler = new DiscordLogger(
            webhookUrl: $webhookUrl,
            enabled: $enabled,
            mentionRoleId: $mentionRoleId,
            level: $level,
        );

        return new Logger('discord', [$handler]);
    }
}
