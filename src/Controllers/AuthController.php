<?php
namespace App\Controllers;

use App\Services\AuthService;
use Core\Response;

class AuthController
{
    protected $service;

    public function __construct(AuthService $service)
    {
        $this->service = $service;
    }

    // CSRF helpers
    protected function ensureCsrfToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    protected function isPostRequest(): bool
    {
        return $_SERVER['REQUEST_METHOD'] ?? '' === 'POST';
    }

    protected function validateCsrf(): bool
    {
        if (!$this->isPostRequest()) return true;
        $token = $_POST['_csrf'] ?? '';
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    public function showLoginForm(): Response
    {
        $csrf = $this->ensureCsrfToken();
        $flash = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return Response::render('auth/login.twig', [
            'csrf_token' => $csrf,
            'flash' => $flash,
            'old' => $_POST ?? [],
        ]);
    }

    public function login(): Response
    {
        if (!$this->validateCsrf()) {
            $_SESSION['flash']['error'] = 'Invalid CSRF token.';
            return Response::redirect('/auth/login');
        }
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        $success = $this->service->login($email, $password);
        if ($success) {
            $_SESSION['flash']['success'] = 'Login successful.';
            return Response::redirect('/dashboard');
        }
        $_SESSION['flash']['error'] = 'Invalid credentials.';
        return Response::render('auth/login.twig', [
            'csrf_token' => $this->ensureCsrfToken(),
            'flash' => $_SESSION['flash'],
            'old' => ['email' => $email],
        ]);
    }

    public function showRegisterForm(): Response
    {
        $csrf = $this->ensureCsrfToken();
        $flash = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return Response::render('auth/register.twig', [
            'csrf_token' => $csrf,
            'flash' => $flash,
            'old' => $_POST ?? [],
        ]);
    }

    public function register(): Response
    {
        if (!$this->validateCsrf()) {
            $_SESSION['flash']['error'] = 'Invalid CSRF token.';
            return Response::redirect('/auth/register');
        }
        $data = $_POST ?? [];
        $result = $this->service->register($data);
        if ($result['success'] ?? false) {
            $_SESSION['flash']['success'] = 'Registration successful. Please verify your email.';
            return Response::redirect('/auth/login');
        }
        $_SESSION['flash']['error'] = 'Registration failed.';
        $errors = $result['errors'] ?? [];
        return Response::render('auth/register.twig', [
            'csrf_token' => $this->ensureCsrfToken(),
            'flash' => $_SESSION['flash'],
            'errors' => $errors,
            'old' => $data,
        ]);
    }

    public function logout(): Response
    {
        if (!$this->validateCsrf()) {
            $_SESSION['flash']['error'] = 'Invalid CSRF token.';
            return Response::redirect('/auth/login');
        }
        $this->service->logout();
        $_SESSION['flash']['success'] = 'Logged out successfully.';
        return Response::redirect('/auth/login');
    }

    public function verifyEmail(string $token): Response
    {
        $ok = $this->service->verifyEmail($token);
        if ($ok) {
            $_SESSION['flash']['success'] = 'Email verified. You can login.';
        } else {
            $_SESSION['flash']['error'] = 'Invalid verification token.';
        }
        return Response::redirect('/auth/login');
    }

    public function showForgotPasswordForm(): Response
    {
        $csrf = $this->ensureCsrfToken();
        return Response::render('auth/forgot.twig', ['csrf_token' => $csrf, 'flash' => ($_SESSION['flash'] ?? [])]);
    }

    public function sendResetLink(): Response
    {
        if (!$this->validateCsrf()) {
            $_SESSION['flash']['error'] = 'Invalid CSRF token.';
            return Response::redirect('/auth/forgot');
        }
        $email = $_POST['email'] ?? '';
        $this->service->requestPasswordReset($email);
        $_SESSION['flash']['success'] = 'If an account exists, a reset link has been sent to the email.';
        return Response::redirect('/auth/login');
    }

    public function showResetForm(string $token): Response
    {
        $csrf = $this->ensureCsrfToken();
        return Response::render('auth/reset.twig', ['csrf_token' => $csrf, 'token' => $token, 'flash' => ($_SESSION['flash'] ?? [])]);
    }

    public function resetPassword(): Response
    {
        if (!$this->validateCsrf()) {
            $_SESSION['flash']['error'] = 'Invalid CSRF token.';
            return Response::redirect('/auth/forgot');
        }
        $token = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';
        $ok = $this->service->resetPassword($token, $password);
        if ($ok) {
            $_SESSION['flash']['success'] = 'Password reset successful. Please login.';
            return Response::redirect('/auth/login');
        }
        $_SESSION['flash']['error'] = 'Invalid token or password did not meet requirements.';
        return Response::redirect('/auth/reset/' . $token);
    }
}
