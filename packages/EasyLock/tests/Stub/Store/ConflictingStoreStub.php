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

    /**
     * @var float[]
     */
    private array $ttls = [];

    public function __construct(
        private readonly int $conflictCount,
        private readonly int $expirationCount = 0,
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

    /**
     * @return float[]
     */
    public function getTtls(): array
    {
        return $this->ttls;
    }

    public function putOffExpiration(Key $key, float $ttl): void
    {
        $this->ttls[] = $ttl;
        $this->decorated->putOffExpiration($key, $ttl);
    }

    public function save(Key $key): void
    {
        ++$this->saveCallCount;

        if ($this->saveCallCount <= $this->conflictCount) {
            throw new LockConflictedException();
        }

        if ($this->saveCallCount <= $this->conflictCount + $this->expirationCount) {
            throw new LockExpiredException();
        }

        $this->decorated->save($key);
    }
}
