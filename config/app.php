<?php

declare(strict_types=1);

return [
    'name' => $_ENV['APP_NAME'] ?? 'AI Labs Community Platform',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url' => $_ENV['APP_URL'] ?? 'https://ailabs.1proamonservice.eu',
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Europe/Paris',
    'locale' => $_ENV['APP_LOCALE'] ?? 'en',
    'supported_locales' => ['en', 'fr', 'de', 'es'],
    'version' => '1.0.0',
];