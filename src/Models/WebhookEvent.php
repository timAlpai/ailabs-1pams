<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\App;
use App\Core\Database;

/**
 * WebhookEvent Model
 * 
 * Handles idempotency for webhook events
 */
class WebhookEvent
{
    private ?string $id = null;
    private string $eventType;
    private string $source = 'paypal';
    private array $payload = [];
    private bool $processed = false;
    private ?\DateTime $processedAt = null;
    private ?string $errorMessage = null;
    private int $retryCount = 0;
    private ?\DateTime $createdAt = null;

    private Database $db;

    public function __construct(array $data = [])
    {
        $this->db = App::getInstance()->getDatabase();
        
        if (!empty($data)) {
            $this->fill($data);
        }
    }

    /**
     * Fill model from array
     */
    public function fill(array $data): self
    {
        $this->id = $data['id'] ?? null;
        $this->eventType = $data['event_type'] ?? '';
        $this->source = $data['source'] ?? 'paypal';
        $this->payload = json_decode($data['payload'] ?? '{}', true);
        $this->processed = (bool)($data['processed'] ?? false);
        $this->processedAt = isset($data['processed_at']) ? new \DateTime($data['processed_at']) : null;
        $this->errorMessage = $data['error_message'] ?? null;
        $this->retryCount = (int)($data['retry_count'] ?? 0);
        $this->createdAt = isset($data['created_at']) ? new \DateTime($data['created_at']) : null;

        return $this;
    }

    /**
     * Check if event has been processed
     */
    public static function exists(string $eventId): bool
    {
        $db = App::getInstance()->getDatabase();
        $result = $db->fetchOne(
            "SELECT id FROM webhook_events WHERE id = ?",
            [$eventId]
        );
        return $result !== null;
    }

    /**
     * Find event by ID
     */
    public static function findById(string $id): ?self
    {
        $db = App::getInstance()->getDatabase();
        $data = $db->fetchOne(
            "SELECT * FROM webhook_events WHERE id = ?",
            [$id]
        );
        return $data ? (new self())->fill($data) : null;
    }

    /**
     * Store webhook event
     */
    public function save(): bool
    {
        $sql = "INSERT INTO webhook_events (id, event_type, source, payload, processed, processed_at, error_message, retry_count)
                VALUES (?, ?, ?, ?::jsonb, ?, ?, ?, ?)
                ON CONFLICT (id) DO UPDATE SET
                    processed = EXCLUDED.processed,
                    processed_at = EXCLUDED.processed_at,
                    error_message = EXCLUDED.error_message,
                    retry_count = EXCLUDED.retry_count";

        $affected = $this->db->query($sql, [
            $this->id,
            $this->eventType,
            $this->source,
            json_encode($this->payload),
            $this->processed,
            $this->processedAt?->format('Y-m-d H:i:s'),
            $this->errorMessage,
            $this->retryCount,
        ])->rowCount();

        return $affected > 0;
    }

    /**
     * Mark as processed
     */
    public function markProcessed(): void
    {
        $this->processed = true;
        $this->processedAt = new \DateTime();
        $this->save();
    }

    /**
     * Mark as failed
     */
    public function markFailed(string $errorMessage): void
    {
        $this->processed = false;
        $this->errorMessage = $errorMessage;
        $this->retryCount++;
        $this->save();
    }

    /**
     * Create new webhook event
     */
    public static function create(string $id, string $eventType, array $payload, string $source = 'paypal'): self
    {
        $event = new self();
        $event->id = $id;
        $event->eventType = $eventType;
        $event->payload = $payload;
        $event->source = $source;
        $event->save();

        return $event;
    }

    // Getters
    public function getId(): ?string { return $this->id; }
    public function getEventType(): string { return $this->eventType; }
    public function getSource(): string { return $this->source; }
    public function getPayload(): array { return $this->payload; }
    public function isProcessed(): bool { return $this->processed; }
    public function getErrorMessage(): ?string { return $this->errorMessage; }
    public function getRetryCount(): int { return $this->retryCount; }
}