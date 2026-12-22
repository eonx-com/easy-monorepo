<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Stub\Factory;

use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\SharedLockInterface;

final class NoAutoReleaseLockFactoryStub extends LockFactory
{
    public function createLock(string $resource, ?float $ttl = 300.0, bool $autoRelease = true): SharedLockInterface
    {
        return parent::createLock($resource, $ttl, false);
    }
}
