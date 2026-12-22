<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Stub\Store;

use Symfony\Component\Lock\Exception\LockConflictedException;
use Symfony\Component\Lock\Exception\LockExpiredException;
use Symfony\Component\Lock\Key;
use Symfony\Component\Lock\PersistingStoreInterface;
use Symfony\Component\Lock\Store\InMemoryStore;

final class ConflictingStoreStub implements PersistingStoreInterface
{
    private readonly InMemoryStore $decorated;

    private int $saveCallCount = 0;

    public function __construct(
        private readonly int $conflictCount,
        private readonly ?float $initialTtl = null,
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

    public function getSaveCallCount(): int
    {
        return $this->saveCallCount;
    }

    public function putOffExpiration(Key $key, float $ttl): void
    {
        $this->decorated->putOffExpiration($key, $ttl);
    }

    public function save(Key $key): void
    {
        ++$this->saveCallCount;

        if ($this->initialTtl !== null) {
            $key->reduceLifetime($this->initialTtl);
        }

        if ($this->saveCallCount <= $this->conflictCount) {
            throw new LockConflictedException();
        }

        if ($key->isExpired()) {
            throw new LockExpiredException();
        }

        $this->decorated->save($key);
    }
}
