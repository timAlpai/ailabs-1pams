<?php

declare(strict_types=1);

return [
    'default' => [
        'scheme' => 'tcp',
        'host' => $_ENV['REDIS_HOST'] ?? 'localhost',
        'port' => (int)($_ENV['REDIS_PORT'] ?? 6379),
        'password' => $_ENV['REDIS_PASSWORD'] ?? null,
        'database' => (int)($_ENV['REDIS_DATABASE'] ?? 0),
        'timeout' => 2.5,
        'read_timeout' => 2.5,
        'persistent' => true,
    ],
    
    // Prefix for all keys
    'prefix' => 'ailabs:',
    
    // Cache TTLs (in seconds)
    'ttl' => [
        'member_status' => 3600,
        'member_tier' => 3600,
        'content' => 3600,
        'content_list' => 600,
        'session' => (int)($_ENV['SESSION_LIFETIME'] ?? 2592000),
    ],
    
    // Pub/Sub channels
    'channels' => [
        'member_activated' => 'member:activated',
        'member_deactivated' => 'member:deactivated',
        'member_updated' => 'member:updated',
        'subscription_renewed' => 'subscription:renewed',
        'subscription_expired' => 'subscription:expired',
    ],
];