<?php
namespace App\Middleware;

class AuthMiddleware
{
    // Optional requirements
    protected ?string $requiredTier = null;
    protected bool $requireVerified = false;
    protected bool $requireGuestOnly = false; // if true, only guests allowed

    /**
     * Handle the incoming request.
     * @param array $request
     * @return mixed
     */
    public function handle(array $request)
    {
        $isApi = $this->isApiRoute($request);

        // Basic authentication check
        $isAuthenticated = false;
        try {
            // Prefer \Core\Auth::check() if available
            if (method_exists('\\Core\\Auth', 'check')) {
                $isAuthenticated = (bool) \Core\Auth::check();
            } elseif (method_exists('\\Core\\Auth', 'user')) {
                $user = \Core\Auth::user();
                $isAuthenticated = $user !== null;
            }
        } catch (\Throwable $e) {
            $isAuthenticated = false;
        }

        $user = null;
        if (method_exists('\\Core\\Auth', 'user')) {
            $user = \Core\Auth::user();
        } elseif (isset($GLOBALS['current_user'])) {
            $user = $GLOBALS['current_user'];
        }

        // Build intended URL for redirect after login
        $intended = $this->buildIntendedUrl($request);

        // If not authenticated, redirect to login (API: JSON 401)
        if (!$isAuthenticated) {
            if ($isApi) {
                return \Core\Response::json(['error' => 'Authentication required'], 401);
            }
            // Persist intended URL for post-login redirect
            $this->storeIntendedUrl($intended);
            $this->setFlash('Please log in to continue');
            $loginUrl = '/auth/login';
            if ($intended) {
                $loginUrl .= '?redirect=' . urlencode($intended);
            }
            return \Core\Response::redirect($loginUrl);
        }

        // Optional: require guest (only for pages like login/register)
        if ($this->requireGuestOnly) {
            if ($isApi) {
                return \Core\Response::json(['error' => 'Already authenticated'], 403);
            }
            return \Core\Response::redirect('/');
        }

        // Optional: require specific tier
        if ($this->requiredTier !== null) {
            $userTier = $this->extractUserTier($user);
            if ($userTier !== $this->requiredTier) {
                if ($isApi) {
                    return \Core\Response::json(['error' => 'Insufficient tier'], 403);
                }
                // Redirect to a tier upgrade/info page
                if ($intended) {
                    // preserve intent
                    $_SESSION['_auth_intended'] = $intended;
                }
                $this->setFlash('Access restricted to higher tier');
                return \Core\Response::redirect('/account/tiers');
            }
        }

        // Optional: require email verified
        if ($this->requireVerified) {
            $isVerified = $this->isUserVerified($user);
            if (!$isVerified) {
                if ($isApi) {
                    return \Core\Response::json(['error' => 'Email not verified'], 403);
                }
                $this->setFlash('Please verify your email to continue');
                return \Core\Response::redirect('/auth/verify-email');
            }
        }

        // All good
        return null;
    }

    // Optional helpers
    public function requireAuth(): self
    {
        // Fluent interface for enabling auth requirements
        return $this;
    }

    public function requireGuest(): self
    {
        $this->requireGuestOnly = true;
        return $this;
    }

    public function requireTier(string $tier): self
    {
        $this->requiredTier = $tier;
        return $this;
    }

    public function requireVerified(): self
    {
        $this->requireVerified = true;
        return $this;
    }

    // Internal helpers
    protected function isApiRoute(array $request): bool
    {
        // Heuristic: API if path starts with /api/ or header Accept includes application/json
        $path = $request['path'] ?? '';
        if (strpos($path, '/api/') === 0) return true;
        if (!empty($request['headers']['Accept']) && strpos(strtolower($request['headers']['Accept']), 'application/json') !== false) {
            return true;
        }
        return false;
    }

    protected function buildIntendedUrl(array $request): string
    {
        $path = $request['path'] ?? '/';
        $qs = '';
        if (!empty($request['query'])) {
            $qs = http_build_query($request['query']);
        } elseif (!empty($request['queries'])) {
            $qs = http_build_query($request['queries']);
        } elseif (!empty($request['get'])) {
            $qs = http_build_query($request['get']);
        }
        if ($qs !== '') {
            return $path . '?' . $qs;
        }
        return $path;
    }

    protected function storeIntendedUrl(string $url): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_auth_intended'] = $url;
        }
    }

    protected function setFlash(string $message): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['flash'] = $message;
        }
    }

    protected function extractUserTier($user): ?string
    {
        if (!$user) return null;
        if (property_exists($user, 'tier')) {
            return $user->tier;
        }
        if (is_object($user) && method_exists($user, 'getTier')) {
            return $user->getTier();
        }
        return null;
    }

    protected function isUserVerified($user): bool
    {
        if (!$user) return false;
        if (property_exists($user, 'verified') && is_bool($user->verified)) {
            return $user->verified;
        }
        if (method_exists($user, 'isVerified')) {
            return (bool) $user->isVerified();
        }
        // Fallback: assume verified if no field present
        return true;
    }
}
