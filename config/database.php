<?php

declare(strict_types=1);

return [
    'default' => [
        'driver' => 'pgsql',
        'host' => $_ENV['DB_HOST'] ?? 'localhost',
        'port' => (int)($_ENV['DB_PORT'] ?? 5432),
        'database' => $_ENV['DB_NAME'] ?? 'ailabs',
        'username' => $_ENV['DB_USER'] ?? 'ailabs_user',
        'password' => $_ENV['DB_PASSWORD'] ?? '',
        'charset' => 'utf8',
        'schema' => $_ENV['DB_SCHEMA'] ?? 'public',
        'sslmode' => $_ENV['DB_SSLMODE'] ?? 'prefer',
    ],
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ],
];