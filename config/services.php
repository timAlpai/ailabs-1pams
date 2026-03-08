<?php

declare(strict_types=1);

return [
    'discord' => [
        'enabled' => true,
        'token' => $_ENV['DISCORD_BOT_TOKEN'] ?? '',
        'guild_id' => $_ENV['DISCORD_GUILD_ID'] ?? '',
        'roles' => [
            'builder' => $_ENV['DISCORD_BUILDER_ROLE_ID'] ?? '',
            'advanced' => $_ENV['DISCORD_ADVANCED_ROLE_ID'] ?? '',
        ],
    ],
    
    'telegram' => [
        'enabled' => true,
        'token' => $_ENV['TELEGRAM_BOT_TOKEN'] ?? '',
        'channels' => [
            'general' => $_ENV['TELEGRAM_GENERAL_CHANNEL_ID'] ?? '',
            'builder' => $_ENV['TELEGRAM_BUILDER_CHANNEL_ID'] ?? '',
            'advanced' => $_ENV['TELEGRAM_ADVANCED_CHANNEL_ID'] ?? '',
        ],
    ],
    
    'shared' => [
        'api_base_url' => $_ENV['APP_URL'] ?? 'https://ailabs.1proamonservice.eu',
        'api_timeout' => 30,
        'retry_attempts' => 3,
        'retry_delay' => 5,
    ],
];