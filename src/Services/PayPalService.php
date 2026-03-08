<?php
namespace App\Services;

// GuzzleHttp is optional in the environment; reference by FQCN to avoid autoload dependency here

class PayPalService
{
    /** @var Client */
    private $client;
    /** @var array */
    private $config;
    /** @var string */
    private $mode;
    /** @var string */
    private $baseUri;
    /** @var string|null */
    private $token;
    /** @var int */
    private $tokenExpiresAt;

    public function __construct()
    {
        $this->config = $this->loadConfig();
        $this->mode = (isset($this->config['mode']) && strtolower($this->config['mode']) === 'live') ? 'live' : 'sandbox';
        $this->baseUri = $this->mode === 'live' ? 'https://api.paypal.com' : 'https://api.sandbox.paypal.com';
        $this->client = new \GuzzleHttp\Client(['base_uri' => $this->baseUri, 'timeout' => 30]);
        $this->token = null;
        $this->tokenExpiresAt = 0;
    }

    /** Load PayPal configuration from config/paypal.php. */
    private function loadConfig(): array
    {
        $path = __DIR__ . '/../../config/paypal.php';
        if (file_exists($path)) {
            $cfg = include $path;
            return is_array($cfg) ? $cfg : [];
        }
        return [];
    }

    /** Obtain an OAuth access token from PayPal. */
    private function getAccessToken(): string
    {
        if ($this->token && $this->tokenExpiresAt > 0 && time() < $this->tokenExpiresAt) {
            return $this->token;
        }

        $clientId = $this->config['client_id'] ?? '';
        $clientSecret = $this->config['client_secret'] ?? '';
        if (empty($clientId) || empty($clientSecret)) {
            throw new \RuntimeException('PayPal credentials are not configured.');
        }

        try {
            $response = $this->client->post('/v1/oauth2/token', [
                'auth' => [$clientId, $clientSecret],
                'form_params' => ['grant_type' => 'client_credentials']
            ]);
            $data = json_decode($response->getBody()->getContents(), true);
            $this->token = $data['access_token'] ?? '';
            $expiresIn = isset($data['expires_in']) ? (int)$data['expires_in'] : 0;
            $this->tokenExpiresAt = time() + max(1, $expiresIn - 60);
            if (empty($this->token)) {
                throw new \RuntimeException('Failed to obtain PayPal access token.');
            }
            return $this->token;
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            // Log and rethrow with meaningful message
            error_log('PayPal authentication error: ' . $e->getMessage());
            throw new \RuntimeException('PayPal authentication failed.');
        }
    }

    /** Generic request wrapper with simple retry for transient errors. */
    private function request(string $method, string $path, ?array $payload = null, ?array $query = null): array
    {
        $token = $this->getAccessToken();
        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        $maxRetries = 3;
        $backoffMs = 200; // initial backoff

        for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
            try {
                $options = [
                    'headers' => $headers,
                    'http_errors' => false,
                ];
                if ($payload !== null) {
                    $options['json'] = $payload;
                }
                if ($query !== null) {
                    $options['query'] = $query;
                }

                $response = $this->client->request($method, $path, $options);
                $status = $response->getStatusCode();
                $body = $response->getBody()->getContents();
                $data = json_decode($body, true);

                if ($status >= 200 && $status < 300) {
                    return ['status' => $status, 'data' => $data];
                }

                $message = isset($data['message']) ? $data['message'] : 'PayPal API error';
                if ($status >= 500 || $status === 429) {
                    // transient - retry
                    usleep($backoffMs * 1000);
                    $backoffMs *= 2;
                    continue;
                }
                throw new \RuntimeException($message);
            } catch (\GuzzleHttp\Exception\RequestException $e) {
                if ($e->hasResponse()) {
                    $status = $e->getResponse()->getStatusCode();
                    $bodyText = (string)$e->getResponse()->getBody();
                    $decoded = json_decode($bodyText, true);
                    $message = $decoded['message'] ?? $e->getMessage();
                    if ($status >= 500 || $status === 429) {
                        usleep($backoffMs * 1000);
                        $backoffMs *= 2;
                        continue;
                    }
                    error_log("PayPal API error ($status): $message");
                    throw new \RuntimeException($message);
                } else {
                    error_log("PayPal request failed: " . $e->getMessage());
                    throw new \RuntimeException('PayPal request failed.');
                }
            }
        }

        throw new \RuntimeException('PayPal request failed after retries.');
    }

    /** Create a billing plan for a given tier/interval. Returns the plan ID. */
    public function createPlan(string $tier, string $interval): string
    {
        $amount = isset($this->config['plans'][$tier]['amount']) ? (string)$this->config['plans'][$tier]['amount'] : '9.99';
        $currency = $this->config['currency'] ?? 'USD';
        $planName = isset($this->config['plans'][$tier]['name']) ? $this->config['plans'][$tier]['name'] : 'Subscription Plan ' . strtoupper($tier);
        $planDescription = isset($this->config['plans'][$tier]['description']) ? $this->config['plans'][$tier]['description'] : 'Auto-renewing subscription';

        $frequency = strtoupper($interval);
        if (!in_array($frequency, ['DAY', 'WEEK', 'MONTH', 'YEAR'])) {
            $frequency = 'MONTH';
        }

        $payload = [
            'name' => $planName,
            'description' => $planDescription,
            'type' => 'INFINITE',
            'payment_definitions' => [
                [
                    'name' => 'Regular Payments',
                    'type' => 'REGULAR',
                    'frequency' => $frequency,
                    'frequency_interval' => '1',
                    'amount' => [
                        'value' => $amount,
                        'currency' => $currency
                    ],
                    'cycles' => '0'
                ]
            ],
            'merchant_preferences' => [
                'setup_fee' => ['value' => '0', 'currency' => $currency],
                'return_url' => isset($this->config['return_url']) ? $this->config['return_url'] : 'https://example.com/paypal/success',
                'cancel_url' => isset($this->config['cancel_url']) ? $this->config['cancel_url'] : 'https://example.com/paypal/cancel',
                'auto_bill_amount' => 'YES',
                'initial_fail_amount_action' => 'CONTINUE',
                'max_fail_attempts' => '0'
            ]
        ];

        $res = $this->request('POST', '/v1/billing/plans', $payload);
        if (!empty($res) && isset($res['data']) && isset($res['data']['id'])) {
            return (string)$res['data']['id'];
        }
        throw new \RuntimeException('Failed to create PayPal plan.');
    }

    /** Create a subscription for a given plan and member. Returns subscription_id and approval_url. */
    public function createSubscription(string $planId, string $memberId): array
    {
        $startTime = (new \DateTime('now', new \DateTimeZone('UTC')))->modify('+1 minute')->format(\DateTime::ATOM);
        $currency = $this->config['currency'] ?? 'USD';
        $subscriberEmail = isset($this->config['subscriber_email']) ? $this->config['subscriber_email'] : $memberId . '@example.com';

        $payload = [
            'plan_id' => $planId,
            'start_time' => $startTime,
            'subscriber' => [
                'email_address' => $subscriberEmail
            ],
            'application_context' => [
                'brand_name' => isset($this->config['brand_name']) ? $this->config['brand_name'] : 'AI Labs',
                'locale' => 'en-US',
                'shipping_preference' => 'NO_SHIPPING',
                'user_action' => 'SUBSCRIBE_NOW',
                'return_url' => isset($this->config['return_url']) ? $this->config['return_url'] : 'https://example.com/paypal/subscribe/return',
                'cancel_url' => isset($this->config['cancel_url']) ? $this->config['cancel_url'] : 'https://example.com/paypal/subscribe/cancel'
            ]
        ];

        $res = $this->request('POST', '/v1/billing/subscriptions', $payload);
        if (!empty($res) && isset($res['data'])) {
            $data = $res['data'];
            $subscriptionId = $data['id'] ?? null;
            $approvalUrl = null;
            if (isset($data['links'])) {
                foreach ($data['links'] as $link) {
                    if (isset($link['rel']) && strtolower($link['rel']) === 'approve' && isset($link['href'])) {
                        $approvalUrl = $link['href'];
                        break;
                    }
                }
            }
            if ($subscriptionId) {
                return ['subscription_id' => $subscriptionId, 'approval_url' => $approvalUrl];
            }
        }
        throw new \RuntimeException('Failed to create PayPal subscription.');
    }

    /** Get subscription details by ID. */
    public function getSubscription(string $subscriptionId): array
    {
        $res = $this->request('GET', '/v1/billing/subscriptions/' . urlencode($subscriptionId));
        if (!empty($res) && isset($res['data'])) {
            return $res['data'];
        }
        throw new \RuntimeException('Failed to fetch PayPal subscription.');
    }

    /** Cancel a subscription with a reason. */
    public function cancelSubscription(string $subscriptionId, string $reason): bool
    {
        $payload = ['reason' => $reason];
        $res = $this->request('POST', '/v1/billing/subscriptions/' . urlencode($subscriptionId) . '/cancel', $payload);
        // If PayPal returns 204/200, consider it a success
        return isset($res['status']) && in_array($res['status'], [204, 200]);
    }

    /** Verify webhook signature for an incoming webhook. Returns true if verification succeeds. */
    public function verifyWebhookSignature(string $body, array $headers): bool
    {
        $payload = [
            'auth_algo' => $headers['PayPal-Auth-Algo'] ?? $headers['Paypal-Auth-Algo'] ?? '',
            'transmission_id' => $headers['PayPal-Transmission-Id'] ?? $headers['Paypal-Transmission-Id'] ?? '',
            'transmission_time' => $headers['PayPal-Transmission-Time'] ?? $headers['Paypal-Transmission-Time'] ?? '',
            'cert_url' => $headers['PayPal-Cert-Url'] ?? $headers['Paypal-Cert-Url'] ?? '',
            'transmission_sig' => $headers['PayPal-Transmission-Sig'] ?? $headers['Paypal-Transmission-Sig'] ?? '',
            'webhook_id' => $this->config['webhook_id'] ?? '',
            'webhook_event' => json_decode($body, true) ?? $body,
        ];
        $res = $this->request('POST', '/v1/notifications/verify-webhook-signature', $payload);
        if (!empty($res) && isset($res['data']['verification_status'])) {
            return strtolower($res['data']['verification_status']) === 'success';
        }
        return false;
    }

    /** Retrieve plan details by plan ID. */
    public function getPlanDetails(string $planId): array
    {
        $res = $this->request('GET', '/v1/billing/plans/' . urlencode($planId));
        if (!empty($res) && isset($res['data'])) {
            return $res['data'];
        }
        throw new \RuntimeException('Failed to fetch PayPal plan details.');
    }
}
