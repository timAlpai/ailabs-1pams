<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Auth;
use Ramsey\Uuid\Uuid;

/**
 * Member Model
 * 
 * Represents a platform member/user
 */
class Member
{
    private ?string $id = null;
    private string $email;
    private string $passwordHash;
    private ?string $name = null;
    private ?string $discordId = null;
    private ?string $telegramId = null;
    private string $tier = 'free';
    private string $status = 'active';
    private bool $emailVerified = false;
    private ?string $verificationToken = null;
    private ?string $resetToken = null;
    private ?\DateTime $resetTokenExpiresAt = null;
    private ?string $consentVersion = null;
    private ?\DateTime $consentGivenAt = null;
    private ?\DateTime $createdAt = null;
    private ?\DateTime $updatedAt = null;
    private ?\DateTime $lastLoginAt = null;

    private Database $db;

    public function __construct(array $data = [])
    {
        $this->db = Database::class; // Will be injected via App
        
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
        $this->email = $data['email'] ?? '';
        $this->passwordHash = $data['password_hash'] ?? '';
        $this->name = $data['name'] ?? null;
        $this->discordId = $data['discord_id'] ?? null;
        $this->telegramId = $data['telegram_id'] ?? null;
        $this->tier = $data['tier'] ?? 'free';
        $this->status = $data['status'] ?? 'active';
        $this->emailVerified = (bool)($data['email_verified'] ?? false);
        $this->verificationToken = $data['verification_token'] ?? null;
        $this->resetToken = $data['reset_token'] ?? null;
        $this->resetTokenExpiresAt = isset($data['reset_token_expires_at']) 
            ? new \DateTime($data['reset_token_expires_at']) 
            : null;
        $this->consentVersion = $data['consent_version'] ?? null;
        $this->consentGivenAt = isset($data['consent_given_at']) 
            ? new \DateTime($data['consent_given_at']) 
            : null;
        $this->createdAt = isset($data['created_at']) 
            ? new \DateTime($data['created_at']) 
            : null;
        $this->updatedAt = isset($data['updated_at']) 
            ? new \DateTime($data['updated_at']) 
            : null;
        $this->lastLoginAt = isset($data['last_login_at']) 
            ? new \DateTime($data['last_login_at']) 
            : null;

        return $this;
    }

    /**
     * Find member by ID
     */
    public static function findById(string $id): ?self
    {
        $db = \App\Core\App::getInstance()->getDatabase();
        $data = $db->fetchOne(
            "SELECT * FROM members WHERE id = ?",
            [$id]
        );

        return $data ? (new self())->fill($data) : null;
    }

    /**
     * Find member by email
     */
    public static function findByEmail(string $email): ?self
    {
        $db = \App\Core\App::getInstance()->getDatabase();
        $data = $db->fetchOne(
            "SELECT * FROM members WHERE email = ?",
            [$email]
        );

        return $data ? (new self())->fill($data) : null;
    }

    /**
     * Find member by Discord ID
     */
    public static function findByDiscordId(string $discordId): ?self
    {
        $db = \App\Core\App::getInstance()->getDatabase();
        $data = $db->fetchOne(
            "SELECT * FROM members WHERE discord_id = ?",
            [$discordId]
        );

        return $data ? (new self())->fill($data) : null;
    }

    /**
     * Find member by Telegram ID
     */
    public static function findByTelegramId(string $telegramId): ?self
    {
        $db = \App\Core\App::getInstance()->getDatabase();
        $data = $db->fetchOne(
            "SELECT * FROM members WHERE telegram_id = ?",
            [$telegramId]
        );

        return $data ? (new self())->fill($data) : null;
    }

    /**
     * Create new member
     */
    public static function create(array $data): self
    {
        $member = new self();
        $member->email = $data['email'];
        $member->passwordHash = Auth::hashPassword($data['password']);
        $member->name = $data['name'] ?? null;
        $member->verificationToken = Auth::generateVerificationToken();
        $member->consentVersion = $data['consent_version'] ?? '1.0';
        $member->consentGivenAt = new \DateTime();

        $member->save();

        return $member;
    }

    /**
     * Save member to database
     */
    public function save(): bool
    {
        $db = \App\Core\App::getInstance()->getDatabase();

        if ($this->id) {
            return $this->update();
        }

        return $this->insert();
    }

    /**
     * Insert new member
     */
    private function insert(): bool
    {
        $db = \App\Core\App::getInstance()->getDatabase();

        $sql = "INSERT INTO members (
            email, password_hash, name, discord_id, telegram_id,
            tier, status, email_verified, verification_token,
            consent_version, consent_given_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id";

        $params = [
            $this->email,
            $this->passwordHash,
            $this->name,
            $this->discordId,
            $this->telegramId,
            $this->tier,
            $this->status,
            $this->emailVerified,
            $this->verificationToken,
            $this->consentVersion,
            $this->consentGivenAt?->format('Y-m-d H:i:s'),
        ];

        $this->id = $db->fetchColumn($sql, $params);
        
        return $this->id !== null;
    }

    /**
     * Update existing member
     */
    private function update(): bool
    {
        $db = \App\Core\App::getInstance()->getDatabase();

        $affected = $db->update(
            'members',
            [
                'email' => $this->email,
                'password_hash' => $this->passwordHash,
                'name' => $this->name,
                'discord_id' => $this->discordId,
                'telegram_id' => $this->telegramId,
                'tier' => $this->tier,
                'status' => $this->status,
                'email_verified' => $this->emailVerified,
                'verification_token' => $this->verificationToken,
                'reset_token' => $this->resetToken,
                'reset_token_expires_at' => $this->resetTokenExpiresAt?->format('Y-m-d H:i:s'),
            ],
            'id = ?',
            [$this->id]
        );

        return $affected > 0;
    }

    /**
     * Delete member
     */
    public function delete(): bool
    {
        if (!$this->id) {
            return false;
        }

        $db = \App\Core\App::getInstance()->getDatabase();
        $affected = $db->delete('members', 'id = ?', [$this->id]);

        return $affected > 0;
    }

    /**
     * Verify password
     */
    public function verifyPassword(string $password): bool
    {
        return Auth::verifyPassword($password, $this->passwordHash);
    }

    /**
     * Set new password
     */
    public function setPassword(string $password): void
    {
        $this->passwordHash = Auth::hashPassword($password);
    }

    /**
     * Update last login timestamp
     */
    public function updateLastLogin(): void
    {
        if (!$this->id) {
            return;
        }

        $db = \App\Core\App::getInstance()->getDatabase();
        $db->query(
            "UPDATE members SET last_login_at = NOW() WHERE id = ?",
            [$this->id]
        );

        $this->lastLoginAt = new \DateTime();
    }

    /**
     * Verify email
     */
    public function verifyEmail(): void
    {
        $this->emailVerified = true;
        $this->verificationToken = null;
        $this->save();
    }

    /**
     * Generate password reset token
     */
    public function generateResetToken(): string
    {
        $this->resetToken = Auth::generateResetToken();
        $this->resetTokenExpiresAt = new \DateTime('+1 hour');
        $this->save();

        return $this->resetToken;
    }

    /**
     * Clear reset token
     */
    public function clearResetToken(): void
    {
        $this->resetToken = null;
        $this->resetTokenExpiresAt = null;
        $this->save();
    }

    /**
     * Check if reset token is valid
     */
    public function isResetTokenValid(string $token): bool
    {
        if (!$this->resetToken || !$this->resetTokenExpiresAt) {
            return false;
        }

        if ($this->resetTokenExpiresAt < new \DateTime()) {
            return false;
        }

        return hash_equals($this->resetToken, $token);
    }

    /**
     * Link Discord account
     */
    public function linkDiscord(string $discordId): void
    {
        $this->discordId = $discordId;
        $this->save();
    }

    /**
     * Link Telegram account
     */
    public function linkTelegram(string $telegramId): void
    {
        $this->telegramId = $telegramId;
        $this->save();
    }

    /**
     * Update tier
     */
    public function updateTier(string $tier): void
    {
        $this->tier = $tier;
        $this->save();
    }

    /**
     * Suspend account
     */
    public function suspend(): void
    {
        $this->status = 'suspended';
        $this->save();
    }

    /**
     * Activate account
     */
    public function activate(): void
    {
        $this->status = 'active';
        $this->save();
    }

    /**
     * Check if member has tier access
     */
    public function hasTier(string $requiredTier): bool
    {
        $tierHierarchy = [
            'free' => 0,
            'builder' => 1,
            'advanced' => 2,
        ];

        $currentTier = $tierHierarchy[$this->tier] ?? 0;
        $required = $tierHierarchy[$requiredTier] ?? 0;

        return $currentTier >= $required;
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'discord_id' => $this->discordId,
            'telegram_id' => $this->telegramId,
            'tier' => $this->tier,
            'status' => $this->status,
            'email_verified' => $this->emailVerified,
            'created_at' => $this->createdAt?->format('c'),
            'last_login_at' => $this->lastLoginAt?->format('c'),
        ];
    }

    /**
     * Export data (for GDPR)
     */
    public function exportData(): array
    {
        return [
            'member' => $this->toArray(),
            'subscriptions' => [], // Will be populated by service
            'content' => [], // Will be populated by service
        ];
    }

    // Getters
    public function getId(): ?string { return $this->id; }
    public function getEmail(): string { return $this->email; }
    public function getName(): ?string { return $this->name; }
    public function getDiscordId(): ?string { return $this->discordId; }
    public function getTelegramId(): ?string { return $this->telegramId; }
    public function getTier(): string { return $this->tier; }
    public function getStatus(): string { return $this->status; }
    public function isEmailVerified(): bool { return $this->emailVerified; }
    public function getVerificationToken(): ?string { return $this->verificationToken; }
    public function getCreatedAt(): ?\DateTime { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTime { return $this->updatedAt; }
    public function getLastLoginAt(): ?\DateTime { return $this->lastLoginAt; }
}