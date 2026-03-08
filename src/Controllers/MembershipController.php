<?php
namespace App\Controllers;

use App\Services\MembershipService;
use Core\Response;

class MembershipController
{
    private MembershipService $membershipService;

    public function __construct()
    {
        $this->membershipService = new MembershipService();
    }

    private function validateCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['_csrf'] ?? '';
            $sessionToken = $_SESSION['_csrf'] ?? '';
            if (empty($token) || empty($sessionToken) || !hash_equals($sessionToken, $token)) {
                throw new \Exception('Invalid CSRF token.');
            }
        }
    }

    private function getUserId(): ?int
    {
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    public function listPlans(): Response
    {
        try {
            $plans = $this->membershipService->getPlans();
            return Response::json(['plans' => $plans]);
        } catch (\Throwable $e) {
            return Response::json(['error' => $e->getMessage()], 500);
        }
    }

    public function showSubscribeForm(): Response
    {
        try {
            $plans = $this->membershipService->getPlans();
            return Response::html('membership/subscribe_form', ['plans' => $plans]);
        } catch (\Throwable $e) {
            return Response::json(['error' => $e->getMessage()], 500);
        }
    }

    public function subscribe(): Response
    {
        try {
            $this->validateCsrf();
            $userId = $this->getUserId();
            if (!$userId) {
                return Response::json(['error' => 'User not authenticated'], 401);
            }
            $planId = $_POST['plan_id'] ?? null;
            if (!$planId) {
                throw new \Exception('Plan ID is required.');
            }
            $payload = $_POST;
            $payload['user_id'] = $userId;
            $subscription = $this->membershipService->subscribe($planId, $userId, $payload);
            return Response::json(['success' => true, 'subscription' => $subscription]);
        } catch (\Throwable $e) {
            return Response::json(['error' => $e->getMessage()], 400);
        }
    }

    public function cancel(): Response
    {
        try {
            $this->validateCsrf();
            $userId = $this->getUserId();
            if (!$userId) {
                return Response::json(['error' => 'User not authenticated'], 401);
            }
            $result = $this->membershipService->cancelSubscription($userId);
            return Response::json(['success' => true, 'result' => $result]);
        } catch (\Throwable $e) {
            return Response::json(['error' => $e->getMessage()], 400);
        }
    }

    public function getStatus(): Response
    {
        try {
            $userId = $this->getUserId();
            if (!$userId) {
                return Response::json(['error' => 'User not authenticated'], 401);
            }
            $status = $this->membershipService->getStatus($userId);
            return Response::json(['status' => $status]);
        } catch (\Throwable $e) {
            return Response::json(['error' => $e->getMessage()], 400);
        }
    }

    public function linkDiscord(): Response
    {
        try {
            $this->validateCsrf();
            $userId = $this->getUserId();
            if (!$userId) {
                return Response::json(['error' => 'User not authenticated'], 401);
            }
            $discordId = $_POST['discord_id'] ?? null;
            $result = $this->membershipService->linkDiscord($userId, $discordId);
            return Response::json(['success' => true, 'linked' => $result]);
        } catch (\Throwable $e) {
            return Response::json(['error' => $e->getMessage()], 400);
        }
    }

    public function linkTelegram(): Response
    {
        try {
            $this->validateCsrf();
            $userId = $this->getUserId();
            if (!$userId) {
                return Response::json(['error' => 'User not authenticated'], 401);
            }
            $telegramHandle = $_POST['telegram_handle'] ?? null;
            $result = $this->membershipService->linkTelegram($userId, $telegramHandle);
            return Response::json(['success' => true, 'linked' => $result]);
        } catch (\Throwable $e) {
            return Response::json(['error' => $e->getMessage()], 400);
        }
    }
}
