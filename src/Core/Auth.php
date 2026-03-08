<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Member;
use App\Services\SessionService;
use Ramsey\Uuid\Uuid;

/**
 * Authentication Utilities
 * 
 * Handles authentication, session management, CSRF protection
 */
class Auth
{
    private static ?Member $user = null;
    private static ?SessionService $sessionService = null;

    /**
     * Get current authenticated user
     */
    public static function user(): ?Member
    {
        if (self::$user !== null) {
            return self::$user;
        }

        $sessionId = $_COOKIE[session_name()] ?? null;
        
        if (!$sessionId) {
            return null;
        }

        $sessionService = self::getSessionService();
        $session = $sessionService->get($sessionId);

        if (!$session) {
            return null;
        }

        // Load member
        self::$user = Member::findById($session['member_id']);
        
        return self::$user;
    }

    /**
     * Check if user is authenticated
     */
    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * Check if user is guest
     */
    public static function guest(): bool
    {
        return !self::check();
    }

    /**
     * Get user ID
     */
    public static function id(): ?string
    {
        return self::user()?->getId();
    }

    /**
     * Attempt to authenticate user
     */
    public static function attempt(string $email, string $password, bool $remember = false): bool
    {
        $member = Member::findByEmail($email);

        if (!$member || !$member->verifyPassword($password)) {
            return false;
        }

        if ($member->getStatus() !== 'active') {
            return false;
        }

        return self::login($member, $remember);
    }

    /**
     * Login user
     */
    public static function login(Member $member, bool $remember = false): bool
    {
        // Create session
        $sessionId = bin2hex(random_bytes(64));
        $sessionService = self::getSessionService();
        
        $sessionService->create([
            'id' => $sessionId,
            'member_id' => $member->getId(),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        ]);

        // Set cookie
        $cookieLifetime = (int)($_ENV['SESSION_LIFETIME'] ?? 2592000);
        setcookie(
            session_name(),
            $sessionId,
            [
                'expires' => time() + $cookieLifetime,
                'path' => '/',
                'domain' => '',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Lax',
            ]
        );

        // Cache user object
        self::$user = $member;

        // Update last login
        $member->updateLastLogin();

        return true;
    }

    /**
     * Logout user
     */
    public static function logout(): void
    {
        $sessionId = $_COOKIE[session_name()] ?? null;
        
        if ($sessionId) {
            $sessionService = self::getSessionService();
            $sessionService->delete($sessionId);
        }

        // Delete cookie
        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => true,
                'httponly' => true,
            ]
        );

        self::$user = null;
    }

    /**
     * Check if user has tier
     */
    public static function hasTier(string $tier): bool
    {
        $user = self::user();
        
        if (!$user) {
            return false;
        }

        $tierHierarchy = [
            'free' => 0,
            'builder' => 1,
            'advanced' => 2,
        ];

        $userTier = $tierHierarchy[$user->getTier()] ?? 0;
        $requiredTier = $tierHierarchy[$tier] ?? 0;

        return $userTier >= $requiredTier;
    }

    /**
     * Generate CSRF token
     */
    public static function generateCsrfToken(): string
    {
        if (!isset($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    /**
     * Verify CSRF token
     */
    public static function verifyCsrfToken(?string $token = null): bool
    {
        $token = $token ?? $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        $sessionToken = $_SESSION['_csrf_token'] ?? null;

        if (!$token || !$sessionToken) {
            return false;
        }

        return hash_equals($sessionToken, $token);
    }

    /**
     * Get session service instance
     */
    private static function getSessionService(): SessionService
    {
        if (self::$sessionService === null) {
            self::$sessionService = new SessionService();
        }
        return self::$sessionService;
    }

    /**
     * Generate password reset token
     */
    public static function generateResetToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Generate email verification token
     */
    public static function generateVerificationToken(): string
    {
        return Uuid::uuid4()->toString();
    }

    /**
     * Hash password
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /**
     * Verify password
     */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}