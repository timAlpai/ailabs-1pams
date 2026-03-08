<?php
namespace App\Models;

use DateTime;
use DateInterval;
use PDO;

class Subscription
{
    // Status constants
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';

    // Tier constants (illustrative)
    public const TIER_BRONZE = 'bronze';
    public const TIER_SILVER = 'silver';
    public const TIER_GOLD = 'gold';
    public const TIER_PLATINUM = 'platinum';

    // Table name
    protected const TABLE = 'subscriptions';

    // Properties matching database schema
    public ?string $id = null;
    public ?string $paypal_subscription_id = null;
    public ?string $member_id = null;
    public string $status = self::STATUS_PENDING;
    public ?string $tier = null;
    public ?string $plan_name = null;
    public ?DateTime $started_at = null;
    public ?DateTime $expires_at = null;
    public ?DateTime $cancelled_at = null;
    public ?string $cancel_reason = null;
    public ?DateTime $created_at = null;
    public ?DateTime $updated_at = null;
    public ?float $amount = null;
    public ?string $currency = null;

    // Internal DB access
    protected static function db(): ?PDO
    {
        static $pdo = null;
        if ($pdo !== null) {
            return $pdo;
        }
        $dsn = getenv('DB_DSN');
        $user = getenv('DB_USER');
        $pass = getenv('DB_PASS');
        if (!$dsn) return null;
        try {
            $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            return $pdo;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function __construct(array $data = [])
    {
        $this->fillFromArray($data);
    }

    public function fillFromArray(array $data): void
    {
        if (isset($data['id'])) $this->id = (string)$data['id'];
        if (isset($data['paypal_subscription_id'])) $this->paypal_subscription_id = $data['paypal_subscription_id'];
        if (isset($data['member_id'])) $this->member_id = $data['member_id'];
        if (isset($data['status'])) $this->status = $data['status'];
        if (isset($data['tier'])) $this->tier = $data['tier'];
        if (isset($data['plan_name'])) $this->plan_name = $data['plan_name'];
        if (isset($data['started_at'])) $this->started_at = self::toDateTime($data['started_at']);
        if (isset($data['expires_at'])) $this->expires_at = self::toDateTime($data['expires_at']);
        if (isset($data['cancelled_at'])) $this->cancelled_at = self::toDateTime($data['cancelled_at']);
        if (isset($data['cancel_reason'])) $this->cancel_reason = $data['cancel_reason'];
        if (isset($data['created_at'])) $this->created_at = self::toDateTime($data['created_at']);
        if (isset($data['updated_at'])) $this->updated_at = self::toDateTime($data['updated_at']);
        if (isset($data['amount'])) $this->amount = (float)$data['amount'];
        if (isset($data['currency'])) $this->currency = $data['currency'];
    }

    protected static function toDateTime($value): ?DateTime
    {
        if ($value === null) return null;
        if ($value instanceof DateTime) return $value;
        try {
            return new DateTime($value);
        } catch (\Exception $e) {
            return null;
        }
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'paypal_subscription_id' => $this->paypal_subscription_id,
            'member_id' => $this->member_id,
            'status' => $this->status,
            'tier' => $this->tier,
            'plan_name' => $this->plan_name,
            'started_at' => $this->started_at?->format('Y-m-d H:i:s'),
            'expires_at' => $this->expires_at?->format('Y-m-d H:i:s'),
            'cancelled_at' => $this->cancelled_at?->format('Y-m-d H:i:s'),
            'cancel_reason' => $this->cancel_reason,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
            'amount' => $this->amount,
            'currency' => $this->currency,
        ];
    }

    // --- Static finders ---
    public static function findById(string $id): ?self
    {
        $db = self::db(); if (!$db) return null;
        $stmt = $db->prepare('SELECT * FROM subscriptions WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        return new self($row);
    }

    public static function findByPayPalId(string $paypalSubscriptionId): ?self
    {
        $db = self::db(); if (!$db) return null;
        $stmt = $db->prepare('SELECT * FROM subscriptions WHERE paypal_subscription_id = :pid');
        $stmt->execute([':pid' => $paypalSubscriptionId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        return new self($row);
    }

    public static function findByMemberId(string $memberId): array
    {
        $db = self::db(); if (!$db) return [];
        $stmt = $db->prepare('SELECT * FROM subscriptions WHERE member_id = :mid ORDER BY started_at DESC');
        $stmt->execute([':mid' => $memberId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $r) $out[] = new self($r);
        return $out;
    }

    public static function findActiveByMember(string $memberId): ?self
    {
        $db = self::db(); if (!$db) return null;
        $stmt = $db->prepare("SELECT * FROM subscriptions WHERE member_id = :mid AND status = :stat ORDER BY started_at DESC LIMIT 1");
        $stmt->execute([':mid' => $memberId, ':stat' => self::STATUS_ACTIVE]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        return new self($row);
    }

    public static function findExpiringSoon(int $days = 7): array
    {
        $db = self::db(); if (!$db) return [];
        // Expires within the next $days days
        $stmt = $db->prepare(
            "SELECT * FROM subscriptions WHERE status = :stat AND expires_at <= (NOW() + INTERVAL ':days days') AND expires_at > NOW() ORDER BY expires_at ASC"
        );
        $stmt->bindValue(':stat', self::STATUS_ACTIVE, PDO::PARAM_STR);
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $r) $out[] = new self($r);
        return $out;
    }

    // --- Instance CRUD ---
    public function save(): bool
    {
        $db = self::db(); if (!$db) return false;
        if ($this->id) {
            $stmt = $db->prepare(
                "UPDATE subscriptions SET
                    paypal_subscription_id = :paypal_subscription_id,
                    member_id = :member_id,
                    status = :status,
                    tier = :tier,
                    plan_name = :plan_name,
                    started_at = :started_at,
                    expires_at = :expires_at,
                    cancelled_at = :cancelled_at,
                    cancel_reason = :cancel_reason,
                    amount = :amount,
                    currency = :currency,
                    updated_at = NOW()
                WHERE id = :id"
            );
            $ok = $stmt->execute([
                ':paypal_subscription_id' => $this->paypal_subscription_id,
                ':member_id' => $this->member_id,
                ':status' => $this->status,
                ':tier' => $this->tier,
                ':plan_name' => $this->plan_name,
                ':started_at' => $this->started_at ? $this->started_at->format('Y-m-d H:i:s') : null,
                ':expires_at' => $this->expires_at ? $this->expires_at->format('Y-m-d H:i:s') : null,
                ':cancelled_at' => $this->cancelled_at ? $this->cancelled_at->format('Y-m-d H:i:s') : null,
                ':cancel_reason' => $this->cancel_reason,
                ':amount' => $this->amount,
                ':currency' => $this->currency,
                ':id' => $this->id,
            ]);
            return (bool)$ok && $stmt->rowCount() > 0;
        } else {
            $stmt = $db->prepare(
                "INSERT INTO subscriptions
                    (paypal_subscription_id, member_id, status, tier, plan_name, started_at, expires_at, cancelled_at, cancel_reason, amount, currency, created_at, updated_at)
                 VALUES
                    (:paypal_subscription_id, :member_id, :status, :tier, :plan_name, :started_at, :expires_at, :cancelled_at, :cancel_reason, :amount, :currency, NOW(), NOW())
                 RETURNING id"
            );
            $stmt->execute([
                ':paypal_subscription_id' => $this->paypal_subscription_id,
                ':member_id' => $this->member_id,
                ':status' => $this->status,
                ':tier' => $this->tier,
                ':plan_name' => $this->plan_name,
                ':started_at' => $this->started_at ? $this->started_at->format('Y-m-d H:i:s') : null,
                ':expires_at' => $this->expires_at ? $this->expires_at->format('Y-m-d H:i:s') : null,
                ':cancelled_at' => $this->cancelled_at ? $this->cancelled_at->format('Y-m-d H:i:s') : null,
                ':cancel_reason' => $this->cancel_reason,
                ':amount' => $this->amount,
                ':currency' => $this->currency,
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && isset($row['id'])) {
                $this->id = (string)$row['id'];
                return true;
            }
            return false;
        }
    }

    public function delete(): bool
    {
        if (!$this->id) return false;
        $db = self::db(); if (!$db) return false;
        $stmt = $db->prepare('DELETE FROM subscriptions WHERE id = :id');
        $stmt->execute([':id' => $this->id]);
        return $stmt->rowCount() > 0;
    }

    // Lifecycle actions
    public function activate(): void
    {
        $this->status = self::STATUS_ACTIVE;
        if (!$this->started_at) $this->started_at = new DateTime();
        if (!$this->expires_at) $this->expires_at = (clone $this->started_at)->add(new DateInterval('P30D'));
        $this->save();
    }

    public function suspend(): void
    {
        $this->status = self::STATUS_SUSPENDED;
        $this->updated_at = new DateTime();
        $this->save();
    }

    public function cancel(string $reason): void
    {
        $this->status = self::STATUS_CANCELLED;
        $this->cancelled_at = new DateTime();
        $this->cancel_reason = $reason;
        $this->save();
    }

    public function expire(): void
    {
        $this->status = self::STATUS_EXPIRED;
        $this->updated_at = new DateTime();
        $this->save();
    }

    public function renew(): void
    {
        $now = new DateTime();
        if ($this->expires_at && $now < $this->expires_at) {
            $this->expires_at = $this->expires_at->add(new DateInterval('P30D'));
        } else {
            $this->started_at = $now;
            $this->expires_at = $now->add(new DateInterval('P30D'));
        }
        $this->status = self::STATUS_ACTIVE;
        $this->save();
    }

    public function isActive(): bool
    {
        if ($this->status !== self::STATUS_ACTIVE) return false;
        if ($this->expires_at && $this->expires_at < new DateTime()) return false;
        return true;
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED;
    }

    public function getMember()
    {
        if (!$this->member_id) return null;
        if (class_exists('\App\\Models\\Member')) {
            return \App\Models\Member::findById($this->member_id);
        }
        return null;
    }

    // Days until expiration (nullable if no expiry)
    public function daysUntilExpiration(): ?int
    {
        if (!$this->expires_at) return null;
        $now = new DateTime();
        if ($this->expires_at <= $now) return 0;
        $diff = $now->diff($this->expires_at);
        return (int)$diff->format('%a');
    }

    // Builder for new subscriptions
    public static function builder(string $memberId, string $tier, ?DateTime $expiresAt = null): self
    {
        $s = new self();
        $s->member_id = $memberId;
        $s->tier = $tier;
        $s->status = self::STATUS_PENDING;
        $s->started_at = new DateTime();
        $s->expires_at = $expiresAt ?? (clone $s->started_at)->add(new DateInterval('P30D'));
        return $s;
    }

    // Tier management helpers
    public static function tierLevels(): array
    {
        return [
            self::TIER_BRONZE => 1,
            self::TIER_SILVER => 2,
            self::TIER_GOLD => 3,
            self::TIER_PLATINUM => 4,
        ];
    }

    public function getTierLevel(): int
    {
        $levels = self::tierLevels();
        return isset($levels[$this->tier]) ? $levels[$this->tier] : 0;
    }

    public function upgradeTier(string $newTier): void
    {
        $current = $this->getTierLevel();
        $target = self::tierLevels()[$newTier] ?? 0;
        if ($target > $current) {
            $this->tier = $newTier;
            $this->save();
        }
    }

    public function downgradeTier(string $newTier): void
    {
        $current = $this->getTierLevel();
        $target = self::tierLevels()[$newTier] ?? 0;
        if ($target < $current) {
            $this->tier = $newTier;
            $this->save();
        }
    }
}
