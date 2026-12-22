<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Stub\Locker;

use Closure;
use EonX\EasyLock\Common\Locker\LockerInterface;
use EonX\EasyLock\Common\ValueObject\LockData;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\LockInterface;
use Symfony\Component\Lock\Store\InMemoryStore;

final class LockerStub implements LockerInterface
{
    /**
     * @var array<array{resource: string, ttl: float|null}>
     */
    private array $createLockCalls = [];

    /**
     * @var \Symfony\Component\Lock\LockInterface[]
     */
    private array $createdLocks = [];

    /**
     * @var \EonX\EasyLock\Common\ValueObject\LockData[]
     */
    private array $receivedLockData = [];

    public function createLock(string $resource, ?float $ttl = null): LockInterface
    {
        $this->createLockCalls[] = [
            'resource' => $resource,
            'ttl' => $ttl,
        ];

        $lock = new LockFactory(new InMemoryStore())
            ->createLock($resource, $ttl ?? LockData::DEFAULT_TTL);
        $this->createdLocks[] = $lock;

        return $lock;
    }

    /**
     * @return array<array{resource: string, ttl: float|null}>
     */
    public function getCreateLockCalls(): array
    {
        return $this->createLockCalls;
    }

    /**
     * @return \Symfony\Component\Lock\LockInterface[]
     */
    public function getCreatedLocks(): array
    {
        return $this->createdLocks;
    }

    /**
     * @return \EonX\EasyLock\Common\ValueObject\LockData[]
     */
    public function getReceivedLockData(): array
    {
        return $this->receivedLockData;
    }

    public function processWithLock(LockData $lockData, Closure $func): mixed
    {
        $this->receivedLockData[] = $lockData;

        return $func();
    }
}
