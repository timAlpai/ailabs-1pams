<?php
namespace App\Controllers;

use App\Services\PayPalService;
use App\Models\WebhookEvent;
use App\Http\Response;

class WebhookController
{
    public function handlePayPal(): Response
    {
        $body = file_get_contents('php://input');
        $headers = function_exists('getallheaders') ? getallheaders() : [];

        $paypalService = new PayPalService();
        $signatureValid = false;
        try {
            $signatureValid = $paypalService->verifyWebhookSignature($headers, $body);
        } catch (\Throwable $e) {
            $signatureValid = false;
        }

        if (!$signatureValid) {
            return new Response(400, 'Invalid PayPal signature');
        }

        $payload = json_decode($body, true);
        if (!$payload || !isset($payload['id']) || !isset($payload['event_type'])) {
            return new Response(400, 'Invalid PayPal webhook payload');
        }

        $eventId = (string) $payload['id'];
        if (WebhookEvent::exists($eventId)) {
            return new Response(200, 'OK');
        }

        $eventType = $payload['event_type'] ?? '';

        try {
            if (class_exists('\\App\\Queue\\PayPalWebhookJob')) {
                \App\Queue\PayPalWebhookJob::dispatch($eventId, $eventType, $body);
            } elseif (class_exists('\\App\\Jobs\\ProcessPayPalWebhookJob')) {
                \App\Jobs\ProcessPayPalWebhookJob::queue($eventId, $eventType, $body);
            } else {
                WebhookEvent::recordEvent($eventId, $eventType, $body, 'queued');
            }
        } catch (\Throwable $e) {
        }

        if (!WebhookEvent::exists($eventId)) {
            WebhookEvent::recordEvent($eventId, $eventType, $body, 'queued');
        }

        return new Response(200, 'OK');
    }

    public function health(): Response
    {
        return new Response(200, 'OK');
    }
}
