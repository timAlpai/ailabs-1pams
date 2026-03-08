<?php
declare(strict_types=1);

namespace App\Services;

class BotCommunicationService
{
    public function notifyMembershipActivated(string $memberId, string $tier, \DateTime $expires): void
    {
    }

    public function notifyMembershipCancelled(string $memberId, string $reason): void
    {
    }

    public function notifyMembershipUpgraded(string $memberId, string $oldTier, string $newTier, ?\DateTime $expires): void
    {
    }

    public function notifyMembershipDowngraded(string $memberId, string $newTier, ?\DateTime $expires): void
    {
    }

    public function notifyExpiration(string $memberId, string $tier): void
    {
    }
}
