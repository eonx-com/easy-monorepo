<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Stub\Store;

use Symfony\Component\Lock\Exception\LockStorageException;
use Symfony\Component\Lock\Key;
use Symfony\Component\Lock\PersistingStoreInterface;
use Symfony\Component\Lock\Store\InMemoryStore;

final class FailingOnceStoreStub implements PersistingStoreInterface
{
    private readonly InMemoryStore $decorated;

    private int $putOffExpirationCallCount = 0;

    public function __construct(
        private readonly int $failingCall = 1,
    ) {
        $this->decorated = new InMemoryStore();
    }

    public function delete(Key $key): void
    {
        $this->decorated->delete($key);
    }

    public function exists(Key $key): bool
    {
        return $this->decorated->exists($key);
    }

    public function putOffExpiration(Key $key, float $ttl): void
    {
        ++$this->putOffExpirationCallCount;

        if ($this->putOffExpirationCallCount === $this->failingCall) {
            throw new LockStorageException('Failure');
        }

        $this->decorated->putOffExpiration($key, $ttl);
    }

    public function save(Key $key): void
    {
        $this->decorated->save($key);
    }
}
