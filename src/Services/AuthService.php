<?php
namespace App\Services;

use App\Models\Member;

class AuthService
{
    public function __construct()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    // Registration with email verification
    public function register(array $data): array
    {
        $errors = [];

        $email = isset($data['email']) ? trim(strtolower($data['email'])) : '';
        $password = $data['password'] ?? '';
        $passwordConfirm = $data['password_confirm'] ?? '';

        // Email format validation
        if (!$this->isValidEmail($email)) {
            $errors['email'] = 'Invalid email format';
        } else {
            // Do not reveal existence of email
            $existing = $this->findMemberByEmail($email);
            if ($existing) {
                // Intentionally vague error to avoid info leakage
                $errors['email'] = 'Invalid email format';
            }
        }

        // Password strength validation
        if (!$this->isStrongPassword($password)) {
            $errors['password'] = 'Password must be at least 8 chars, include upper/lowercase letters, a number and a symbol';
        }

        // Password confirmation
        if ($password !== $passwordConfirm) {
            $errors['password_confirm'] = 'Passwords do not match';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Create member
        $member = $this->createMemberSafely($email, password_hash($password, PASSWORD_BCRYPT), bin2hex(random_bytes(16)));
        if (!$member) {
            return ['success' => false, 'errors' => ['general' => 'Registration failed']];
        }

        // Placeholder: send verification email
        $this->sendVerificationEmail($member);

        return ['success' => true, 'member' => $member];
    }

    // Login with rate limiting
    public function login(string $email, string $password): bool
    {
        $rateKeyAttempts = 'login_attempts:' . $email;
        $rateKeyWindow = 'login_window_start:' . $email;

        $attempts = $this->sessionGet($rateKeyAttempts, 0);
        $windowStart = $this->sessionGet($rateKeyWindow, time());

        // 5 attempts per 15 minutes window
        if ($attempts >= 5 && (time() - $windowStart) < 900) {
            return false;
        }

        $member = $this->findMemberByEmail($email);
        $ok = $member && password_verify($password, $this->getPasswordHash($member));

        if ($ok) {
            $this->startSessionForMember($member);
            $this->sessionSet($rateKeyAttempts, 0);
            $this->sessionSet($rateKeyWindow, time());
            return true;
        }

        $this->sessionSet($rateKeyAttempts, $attempts + 1);
        if ($windowStart === null) {
            $this->sessionSet($rateKeyWindow, time());
        }
        return false;
    }

    public function logout(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public function verifyEmail(string $token): bool
    {
        $member = $this->findMemberByVerificationToken($token);
        if (!$member) {
            return false;
        }
        $member->is_verified = true;
        $member->verification_token = null;
        $member->save();
        return true;
    }

    public function requestPasswordReset(string $email): bool
    {
        $member = $this->findMemberByEmail($email);
        if (!$member) {
            // Do not reveal existence
            return true;
        }
        $token = bin2hex(random_bytes(20));
        $member->reset_token = $token;
        $member->reset_token_expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $member->save();
        $this->sendPasswordResetEmail($member, $token);
        return true;
    }

    public function resetPassword(string $token, string $newPassword): bool
    {
        $member = $this->findMemberByResetToken($token);
        if (!$member) {
            return false;
        }
        $expires = strtotime($member->reset_token_expires_at ?? 'now');
        if ($expires < time()) {
            return false;
        }
        if (!$this->isStrongPassword($newPassword)) {
            return false;
        }
        $member->password_hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $member->reset_token = null;
        $member->reset_token_expires_at = null;
        $member->save();
        return true;
    }

    protected function startSessionForMember(Member $member): void
    {
        $_SESSION['user_id'] = $member->id;
        $_SESSION['user_email'] = $member->email;
        $_SESSION['logged_in_at'] = date('Y-m-d H:i:s');
    }

    protected function isValidEmail(string $email): bool
    {
        return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    protected function isStrongPassword(string $password): bool
    {
        if (strlen($password) < 8) return false;
        if (!preg_match('/[A-Z]/', $password)) return false;
        if (!preg_match('/[a-z]/', $password)) return false;
        if (!preg_match('/[0-9]/', $password)) return false;
        if (!preg_match('/[^A-Za-z0-9]/', $password)) return false;
        return true;
    }

    protected function sendVerificationEmail(Member $member): void
    {
        $verifyUrl = 'https://example.org/auth/verify/' . $member->verification_token;
        // Placeholder: in production, enqueue email
        error_log("Verify: {$verifyUrl}");
    }

    protected function sendPasswordResetEmail(Member $member, string $token): void
    {
        $resetUrl = 'https://example.org/auth/reset/' . $token;
        error_log("Reset: {$resetUrl}");
    }

    // Simple session helpers to avoid coupling with a DB-backed session store
    protected function sessionGet(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    protected function sessionSet(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    // Helper methods to accommodate varying Member model implementations
    protected function findMemberByEmail(string $email)
    {
        if (method_exists(Member::class, 'findByEmail')) {
            return Member::findByEmail($email);
        }
        // No generic loadByEmail fallback to avoid relying on possibly absent methods
        return null;
    }

    protected function findMemberByVerificationToken(string $token)
    {
        if (method_exists(Member::class, 'findByVerificationToken')) {
            return Member::findByVerificationToken($token);
        }
        return null;
    }

    protected function findMemberByResetToken(string $token)
    {
        if (method_exists(Member::class, 'findByResetToken')) {
            return Member::findByResetToken($token);
        }
        return null;
    }

    protected function createMemberSafely(string $email, string $hash, string $verificationToken)
    {
        if (method_exists(Member::class, 'create')) {
            return Member::create([
                'email' => $email,
                'password_hash' => $hash,
                'is_verified' => false,
                'verification_token' => $verificationToken,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        $member = new Member();
        if (method_exists($member, 'setEmail')) { $member->setEmail($email); }
        if (method_exists($member, 'setPasswordHash')) { $member->setPasswordHash($hash); }
        if (method_exists($member, 'setIsVerified')) { $member->setIsVerified(false); }
        if (method_exists($member, 'setVerificationToken')) { $member->setVerificationToken($verificationToken); }
        if (method_exists($member, 'setCreatedAt')) { $member->setCreatedAt(date('Y-m-d H:i:s')); }
        if (method_exists($member, 'save')) { $member->save(); }
        return $member;
    }

    protected function getPasswordHash($member)
    {
        if (method_exists($member, 'getPasswordHash')) {
            return $member->getPasswordHash();
        }
        return property_exists($member, 'password_hash') ? $member->password_hash : '';
    }

    protected function getMemberId($member)
    {
        if (method_exists($member, 'getId')) {
            return $member->getId();
        }
        return property_exists($member, 'id') ? $member->id : null;
    }

    protected function getMemberEmail($member)
    {
        if (method_exists($member, 'getEmail')) {
            return $member->getEmail();
        }
        return property_exists($member, 'email') ? $member->email : null;
    }

    protected function getResetTokenExpiresAt($member)
    {
        if (method_exists($member, 'getResetTokenExpiresAt')) {
            return $member->getResetTokenExpiresAt();
        }
        return property_exists($member, 'reset_token_expires_at') ? $member->reset_token_expires_at : null;
    }

    protected function getVerificationToken($member)
    {
        if (method_exists($member, 'getVerificationToken')) {
            return $member->getVerificationToken();
        }
        return property_exists($member, 'verification_token') ? $member->verification_token : null;
    }
}
