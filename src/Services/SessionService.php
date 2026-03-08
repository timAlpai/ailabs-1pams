<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\Database;
use App\Core\Redis;

/**
 * Session Service
 * 
 * Handles session storage in PostgreSQL with Redis caching
 */
class SessionService
{
    private Database $db;
    private ?Redis $redis = null;
    private int $lifetime = 2592000; // 30 days

    public function __construct()
    {
        $this->db = App::getInstance()->getDatabase();
        
        try {
            $this->redis = new Redis();
        } catch (\Exception $e) {
            // Redis optional - continue without caching
        }
    }

    /**
     * Create new session
     */
    public function create(array $data): string
    {
        $sessionId = bin2hex(random_bytes(64));
        
        $sql = "INSERT INTO sessions (id, member_id, ip_address, user_agent, payload, last_activity, created_at)
                VALUES (?, ?, ?, ?, ?::jsonb, NOW(), NOW())";
        
        $this->db->query($sql, [
            $sessionId,
            $data['member_id'] ?? null,
            $data['ip_address'] ?? '',
            $data['user_agent'] ?? '',
            json_encode($data['payload'] ?? [])
        ]);

        // Cache in Redis
        if ($this->redis) {
            $sessionData = $this->getSessionData($sessionId);
            $this->redis->setex("session:{$sessionId}", $this->lifetime, $sessionData);
        }

        return $sessionId;
    }

    /**
     * Get session by ID
     */
    public function get(string $sessionId): ?array
    {
        // Try Redis first
        if ($this->redis) {
            $cached = $this->redis->get("session:{$sessionId}");
            if ($cached) {
                // Update last_activity
                $this->updateActivity($sessionId);
                return $cached;
            }
        }

        // Fetch from database
        $sql = "SELECT * FROM sessions WHERE id = ?";
        $session = $this->db->fetchOne($sql, [$sessionId]);

        if (!$session) {
            return null;
        }

        // Update last_activity
        $this->updateActivity($sessionId);

        // Cache in Redis
        $sessionData = $this->formatSession($session);
        if ($this->redis) {
            $this->redis->setex("session:{$sessionId}", $this->lifetime, $sessionData);
        }

        return $sessionData;
    }

    /**
     * Update session data
     */
    public function update(string $sessionId, array $data): bool
    {
        $updates = [];
        $params = [];

        if (isset($data['payload'])) {
            $updates[] = "payload = ?::jsonb";
            $params[] = json_encode($data['payload']);
        }

        if (isset($data['ip_address'])) {
            $updates[] = "ip_address = ?";
            $params[] = $data['ip_address'];
        }

        if (isset($data['user_agent'])) {
            $updates[] = "user_agent = ?";
            $params[] = $data['user_agent'];
        }

        if (empty($updates)) {
            return false;
        }

        $updates[] = "last_activity = NOW()";
        $params[] = $sessionId;

        $sql = "UPDATE sessions SET " . implode(', ', $updates) . " WHERE id = ?";
        $affected = $this->db->query($sql, $params)->rowCount();

        // Invalidate Redis cache
        if ($this->redis && $affected > 0) {
            $session = $this->db->fetchOne("SELECT * FROM sessions WHERE id = ?", [$sessionId]);
            if ($session) {
                $this->redis->setex("session:{$sessionId}", $this->lifetime, $this->formatSession($session));
            }
        }

        return $affected > 0;
    }

    /**
     * Delete session
     */
    public function delete(string $sessionId): bool
    {
        $affected = $this->db->query("DELETE FROM sessions WHERE id = ?", [$sessionId])->rowCount();

        if ($this->redis) {
            $this->redis->delete("session:{$sessionId}");
        }

        return $affected > 0;
    }

    /**
     * Cleanup expired sessions
     */
    public function cleanup(int $maxAge = 2592000): int
    {
        $sql = "DELETE FROM sessions WHERE last_activity < NOW() - INTERVAL '{$maxAge} seconds'";
        return $this->db->query($sql)->rowCount();
    }

    /**
     * Get all sessions for a member
     */
    public function getMemberSessions(string $memberId): array
    {
        $sql = "SELECT * FROM sessions WHERE member_id = ? ORDER BY last_activity DESC";
        $sessions = $this->db->fetchAll($sql, [$memberId]);

        return array_map([$this, 'formatSession'], $sessions);
    }

    /**
     * Delete all sessions for a member
     */
    public function deleteMemberSessions(string $memberId): bool
    {
        // Get session IDs for Redis cleanup
        $sessions = $this->db->fetchAll(
            "SELECT id FROM sessions WHERE member_id = ?",
            [$memberId]
        );

        // Delete from Redis
        if ($this->redis) {
            foreach ($sessions as $session) {
                $this->redis->delete("session:{$session['id']}");
            }
        }

        // Delete from database
        $affected = $this->db->query(
            "DELETE FROM sessions WHERE member_id = ?",
            [$memberId]
        )->rowCount();

        return $affected > 0;
    }

    /**
     * Update last activity timestamp
     */
    private function updateActivity(string $sessionId): void
    {
        $this->db->query(
            "UPDATE sessions SET last_activity = NOW() WHERE id = ?",
            [$sessionId]
        );
    }

    /**
     * Format session row to array
     */
    private function formatSession(array $row): array
    {
        return [
            'id' => $row['id'],
            'member_id' => $row['member_id'],
            'ip_address' => $row['ip_address'],
            'user_agent' => $row['user_agent'],
            'payload' => json_decode($row['payload'] ?? '{}', true),
            'last_activity' => $row['last_activity'],
            'created_at' => $row['created_at'],
        ];
    }

    /**
     * Get session data for caching
     */
    private function getSessionData(string $sessionId): array
    {
        $session = $this->db->fetchOne("SELECT * FROM sessions WHERE id = ?", [$sessionId]);
        return $session ? $this->formatSession($session) : [];
    }
}