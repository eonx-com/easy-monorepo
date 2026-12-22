<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Stub\Store;

use Symfony\Component\Lock\Key;
use Symfony\Component\Lock\PersistingStoreInterface;
use Throwable;

final readonly class FailingStoreStub implements PersistingStoreInterface
{
    public function __construct(
        private Throwable $throwable,
    ) {}

    public function delete(Key $key): void
    {
        // No body needed
    }

    public function exists(Key $key): bool
    {
        return false;
    }

    public function putOffExpiration(Key $key, float $ttl): void
    {
        // No body needed
    }

    public function save(Key $key): void
    {
        throw $this->throwable;
    }
}
