<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Member;
use App\Models\Subscription;
use App\Services\PayPalService;
use App\Services\BotCommunicationService;
use Throwable;

class MembershipService
{
    private \Redis $redis;
    private PayPalService $paypal;
    private BotCommunicationService $bot;

    public function __construct($redis, $paypal, $bot)
    {
        $this->redis = $redis;
        $this->paypal = $paypal;
        $this->bot = $bot;
    }

    public function subscribe(string $memberId, string $tier, string $interval): array
    {
        $member = Member::find($memberId);

        $sub = new Subscription();
        $sub->member_id = $memberId;
        $sub->tier = $tier;
        $sub->interval = $interval;
        $sub->status = 'active';
        $start = new \DateTime();
        $sub->started_at = $start;

        $expires = clone $start;
        if ($interval === 'monthly') {
            $expires->modify('+1 month');
        } elseif ($interval === 'yearly') {
            $expires->modify('+1 year');
        } else {
            $expires->modify('+30 days');
        }
        $sub->expires_at = $expires;
        $sub->save();

        if ($member) {
            $member->tier = $tier;
            $member->save();
        }

        $status = [
            'member_id' => $memberId,
            'tier' => $tier,
            'interval' => $interval,
            'expires_at' => $expires->format(DateTime::ATOM),
        ];
        $this->redis->set("member:" . $memberId . ":status", json_encode($status), 3600);

        $payload = [
            'type' => 'activated',
            'member_id' => $memberId,
            'tier' => $tier,
            'expires_at' => $expires->format(DateTime::ATOM),
        ];
        $this->redis->publish('member:activated', json_encode($payload));

        $this->bot->notifyMembershipActivated($memberId, $tier, $expires);

        return $status;
    }

    public function cancel(string $memberId, string $reason): bool
    {
        $sub = Subscription::where('member_id', $memberId)->where('status', 'active')->first();
        if (!$sub) {
            return false;
        }

        $sub->status = 'cancelled';
        $sub->cancel_reason = $reason;
        $sub->cancel_at = new \DateTime();
        $sub->save();

        $member = Member::find($memberId);
        if ($member) {
            $member->tier = null;
            $member->save();
        }

        $this->redis->set("member:" . $memberId . ":status", json_encode(['active' => false]), 3600);
        $payload = ['type' => 'deactivated', 'member_id' => $memberId, 'reason' => $reason];
        $this->redis->publish('member:deactivated', json_encode($payload));

        $this->bot->notifyMembershipCancelled($memberId, $reason);
        return true;
    }

    public function upgrade(string $memberId, string $newTier): bool
    {
        $sub = Subscription::where('member_id', $memberId)->where('status', 'active')->first();
        if (!$sub) {
            return false;
        }
        $oldTier = $sub->tier;
        if ($oldTier === $newTier) {
            return true;
        }

        $sub->tier = $newTier;
        $sub->save();

        $member = Member::find($memberId);
        if ($member) {
            $member->tier = $newTier;
            $member->save();
        }

        $expiresAt = $sub->expires_at ? $sub->expires_at->format(DateTime::ATOM) : null;
        $status = ['member_id' => $memberId, 'tier' => $newTier, 'expires_at' => $expiresAt];
        $this->redis->set("member:" . $memberId . ":status", json_encode($status), 3600);

        $this->bot->notifyMembershipUpgraded($memberId, $oldTier, $newTier, $sub->expires_at);
        return true;
    }

    public function downgrade(string $memberId, string $newTier): bool
    {
        $sub = Subscription::where('member_id', $memberId)->where('status', 'active')->first();
        if (!$sub) {
            return false;
        }
        if ($sub->tier === $newTier) {
            return true;
        }

        $sub->tier = $newTier;
        $sub->downgrade_at_renewal = $sub->expires_at;
        $sub->save();

        $this->redis->set("member:" . $memberId . ":status", json_encode(['member_id' => $memberId, 'tier' => $newTier, 'expires_at' => $sub->expires_at->format(DateTime::ATOM)]), 3600);
        $this->bot->notifyMembershipDowngraded($memberId, $newTier, $sub->expires_at);
        return true;
    }

    public function checkExpiration(): void
    {
        $now = new \DateTime();
        $subs = Subscription::where('status', 'active')->where('expires_at', '<=', $now)->get();
        foreach ($subs as $sub) {
            $sub->status = 'expired';
            $sub->save();

            $memberId = $sub->member_id;
            $this->redis->set("member:" . $memberId . ":status", json_encode(['active' => false]), 3600);
            $payload = [
                'subscription_id' => $sub->id,
                'member_id' => $memberId,
                'tier' => $sub->tier,
                'expired_at' => $sub->expires_at->format(DateTime::ATOM),
            ];
            $this->redis->publish('subscription:expired', json_encode($payload));

            $this->bot->notifyExpiration($memberId, $sub->tier);
        }
    }

    public function syncWithPayPal(): void
    {
        $subs = Subscription::where('status', 'active')->get();
        foreach ($subs as $sub) {
            try {
                $paypalId = $sub->paypal_subscription_id ?? '';
                $status = $this->paypal->getSubscriptionStatus($paypalId);
                if (isset($status['active']) && $status['active'] === false) {
                    $sub->status = 'expired';
                    $sub->save();
                    $this->redis->publish('subscription:expired', json_encode(['subscription_id' => $sub->id]));
                }
            } catch (Throwable $e) {
                // ignore errors for sync
            }
        }
    }

    public function getMembershipStatus(string $memberId): array
    {
        $member = Member::find($memberId);
        $subscription = Subscription::where('member_id', $memberId)->first();

        return [
            'member' => $member ? $member->toArray() : null,
            'subscription' => $subscription ? $subscription->toArray() : null,
        ];
    }
}
