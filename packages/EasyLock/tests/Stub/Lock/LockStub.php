<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Stub\Lock;

use RuntimeException;
use Symfony\Component\Lock\LockInterface;

final class LockStub implements LockInterface
{
    private int $refreshCallCount = 0;

    public function __construct(
        private readonly bool $failOnRefresh = false,
    ) {
    }

    public function acquire(bool $blocking = false): bool
    {
        return true;
    }

    public function getRefreshCallCount(): int
    {
        return $this->refreshCallCount;
    }

    public function getRemainingLifetime(): ?float
    {
        return null;
    }

    public function isAcquired(): bool
    {
        return true;
    }

    public function isExpired(): bool
    {
        return false;
    }

    public function refresh(?float $ttl = null): void
    {
        ++$this->refreshCallCount;

        if ($this->failOnRefresh) {
            throw new RuntimeException('Refresh failed');
        }
    }

    public function release(): void
    {
        // No body needed
    }
}
