<?php

declare(strict_types=1);

return [
    'mode' => $_ENV['PAYPAL_MODE'] ?? 'sandbox',
    
    'credentials' => [
        'client_id' => $_ENV['PAYPAL_CLIENT_ID'] ?? '',
        'client_secret' => $_ENV['PAYPAL_CLIENT_SECRET'] ?? '',
    ],
    
    'webhook_id' => $_ENV['PAYPAL_WEBHOOK_ID'] ?? '',
    
    'api_urls' => [
        'sandbox' => 'https://api-m.sandbox.paypal.com',
        'live' => 'https://api-m.paypal.com',
    ],
    
    'plans' => [
        'builder' => [
            'monthly' => [
                'price' => (float)($_ENV['BUILDER_MONTHLY_PRICE'] ?? 25.00),
                'currency' => 'EUR',
                'interval' => 'MONTH',
                'interval_count' => 1,
                'name' => 'Builder Monthly',
                'description' => 'Builder tier - Monthly subscription',
            ],
            'yearly' => [
                'price' => (float)($_ENV['BUILDER_YEARLY_PRICE'] ?? 240.00),
                'currency' => 'EUR',
                'interval' => 'YEAR',
                'interval_count' => 1,
                'name' => 'Builder Yearly',
                'description' => 'Builder tier - Yearly subscription (20% off)',
            ],
        ],
        'advanced' => [
            'monthly' => [
                'price' => (float)($_ENV['ADVANCED_MONTHLY_PRICE'] ?? 75.00),
                'currency' => 'EUR',
                'interval' => 'MONTH',
                'interval_count' => 1,
                'name' => 'Advanced Monthly',
                'description' => 'Advanced tier - Monthly subscription',
            ],
            'yearly' => [
                'price' => (float)($_ENV['ADVANCED_YEARLY_PRICE'] ?? 720.00),
                'currency' => 'EUR',
                'interval' => 'YEAR',
                'interval_count' => 1,
                'name' => 'Advanced Yearly',
                'description' => 'Advanced tier - Yearly subscription (20% off)',
            ],
        ],
    ],
    
    'webhook_events' => [
        'PAYMENT.SALE.COMPLETED',
        'PAYMENT.SALE.REFUNDED',
        'BILLING.SUBSCRIPTION.CANCELLED',
        'BILLING.SUBSCRIPTION.EXPIRED',
        'BILLING.SUBSCRIPTION.SUSPENDED',
        'BILLING.SUBSCRIPTION.RENEWED',
    ],
];