<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\Database;
use App\Core\Redis;
use App\Models\Member;
use App\Models\Subscription;
use App\Services\MembershipService;

/**
 * Webhook Processor Service
 * 
 * Processes PayPal webhook events asynchronously
 */
class WebhookProcessorService
{
    private Database $db;
    private ?Redis $redis;
    private MembershipService $membershipService;
    private BotCommunicationService $botService;

    public function __construct()
    {
        $this->db = App::getInstance()->getDatabase();
        $this->redis = new Redis();
        $this->membershipService = new MembershipService();
        $this->botService = new BotCommunicationService();
    }

    /**
     * Process webhook event
     */
    public function process(array $event): bool
    {
        $eventType = $event['event_type'] ?? '';
        $resource = $event['resource'] ?? [];

        return match ($eventType) {
            'PAYMENT.SALE.COMPLETED' => $this->handlePaymentCompleted($resource),
            'PAYMENT.SALE.REFUNDED' => $this->handlePaymentRefunded($resource),
            'BILLING.SUBSCRIPTION.CANCELLED' => $this->handleSubscriptionCancelled($resource),
            'BILLING.SUBSCRIPTION.EXPIRED' => $this->handleSubscriptionExpired($resource),
            'BILLING.SUBSCRIPTION.SUSPENDED' => $this->handleSubscriptionSuspended($resource),
            'BILLING.SUBSCRIPTION.RENEWED' => $this->handleSubscriptionRenewed($resource),
            default => $this->handleUnknownEvent($event),
        };
    }

    /**
     * Handle payment completed
     */
    private function handlePaymentCompleted(array $resource): bool
    {
        $paypalSubscriptionId = $resource['billing_agreement_id'] ?? null;
        
        if (!$paypalSubscriptionId) {
            return false;
        }

        // Find subscription
        $subscription = Subscription::findByPayPalId($paypalSubscriptionId);
        
        if (!$subscription) {
            return false;
        }

        // Activate subscription
        $subscription->activate();
        $subscription->save();

        // Update member tier
        $member = Member::findById($subscription->getMemberId());
        if ($member) {
            $member->updateTier($subscription->getTier());
        }

        // Publish event for bots
        $this->publishEvent('member:activated', [
            'member_id' => $subscription->getMemberId(),
            'tier' => $subscription->getTier(),
            'discord_id' => $member?->getDiscordId(),
            'telegram_id' => $member?->getTelegramId(),
        ]);

        return true;
    }

    /**
     * Handle payment refunded
     */
    private function handlePaymentRefunded(array $resource): bool
    {
        // Handle refund - possibly downgrade or suspend
        return true;
    }

    /**
     * Handle subscription cancelled
     */
    private function handleSubscriptionCancelled(array $resource): bool
    {
        $paypalSubscriptionId = $resource['id'] ?? null;
        
        if (!$paypalSubscriptionId) {
            return false;
        }

        $subscription = Subscription::findByPayPalId($paypalSubscriptionId);
        
        if (!$subscription) {
            return false;
        }

        $subscription->cancel('User cancelled via PayPal');
        $subscription->save();

        // Get member before updating
        $member = Member::findById($subscription->getMemberId());

        // Downgrade member to free at expiration
        // (they keep access until current period ends)

        return true;
    }

    /**
     * Handle subscription expired
     */
    private function handleSubscriptionExpired(array $resource): bool
    {
        $paypalSubscriptionId = $resource['id'] ?? null;
        
        if (!$paypalSubscriptionId) {
            return false;
        }

        $subscription = Subscription::findByPayPalId($paypalSubscriptionId);
        
        if (!$subscription) {
            return false;
        }

        $subscription->expire();
        $subscription->save();

        // Downgrade member to free
        $member = Member::findById($subscription->getMemberId());
        if ($member) {
            $member->updateTier('free');
        }

        // Publish event for bots
        $this->publishEvent('member:deactivated', [
            'member_id' => $subscription->getMemberId(),
            'reason' => 'subscription_expired',
            'discord_id' => $member?->getDiscordId(),
            'telegram_id' => $member?->getTelegramId(),
        ]);

        return true;
    }

    /**
     * Handle subscription suspended
     */
    private function handleSubscriptionSuspended(array $resource): bool
    {
        $paypalSubscriptionId = $resource['id'] ?? null;
        
        if (!$paypalSubscriptionId) {
            return false;
        }

        $subscription = Subscription::findByPayPalId($paypalSubscriptionId);
        
        if (!$subscription) {
            return false;
        }

        $subscription->suspend();
        $subscription->save();

        // Suspend member access
        $member = Member::findById($subscription->getMemberId());
        if ($member) {
            $member->suspend();
        }

        // Publish event for bots
        $this->publishEvent('member:deactivated', [
            'member_id' => $subscription->getMemberId(),
            'reason' => 'subscription_suspended',
        ]);

        return true;
    }

    /**
     * Handle subscription renewed
     */
    private function handleSubscriptionRenewed(array $resource): bool
    {
        $paypalSubscriptionId = $resource['id'] ?? null;
        
        if (!$paypalSubscriptionId) {
            return false;
        }

        $subscription = Subscription::findByPayPalId($paypalSubscriptionId);
        
        if (!$subscription) {
            return false;
        }

        $subscription->renew();
        $subscription->save();

        // Publish event
        $this->publishEvent('subscription:renewed', [
            'member_id' => $subscription->getMemberId(),
            'new_expires_at' => $subscription->getExpiresAt(),
        ]);

        return true;
    }

    /**
     * Handle unknown event
     */
    private function handleUnknownEvent(array $event): bool
    {
        // Log unknown event for review
        error_log("Unknown PayPal webhook event: " . ($event['event_type'] ?? 'unknown'));
        return true;
    }

    /**
     * Publish event to Redis
     */
    private function publishEvent(string $channel, array $data): void
    {
        if ($this->redis) {
            $this->redis->publish($channel, $data);
        }
    }
}