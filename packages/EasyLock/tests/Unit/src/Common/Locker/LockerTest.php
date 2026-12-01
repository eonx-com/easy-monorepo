<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Common\Locker;

use EonX\EasyLock\Common\Exception\ShouldRetryException;
use EonX\EasyLock\Common\Locker\Locker;
use EonX\EasyLock\Common\Registry\AcquiredLockRegistry;
use EonX\EasyLock\Common\ValueObject\LockData;
use EonX\EasyLock\Tests\Stub\Factory\LockFactoryStub;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;
use ReflectionProperty;
use RuntimeException;
use SplObjectStorage;
use Symfony\Component\Lock\Store\InMemoryStore;

final class LockerTest extends AbstractUnitTestCase
{
    public function testCreateLockCreatesFactoryWhenNoLockFactoryGiven(): void
    {
        $locker = new Locker(new InMemoryStore());

        $lock = $locker->createLock('some-resource');

        self::assertTrue($lock->acquire());

        $lock->release();
    }

    public function testCreateLockUsesGivenLockFactory(): void
    {
        $store = new InMemoryStore();
        $lockFactory = new LockFactoryStub($store);
        $locker = new Locker($store, lockFactory: $lockFactory);

        $lock = $locker->createLock('some-resource');

        self::assertSame(1, $lockFactory->getCreateLockCallCount());
        self::assertTrue($lock->acquire());

        $lock->release();
    }

    public function testProcessWithLockKeepsLockInRegistryOnlyWhileFuncRuns(): void
    {
        $registry = new AcquiredLockRegistry();
        $locker = new Locker(new InMemoryStore(), acquiredLockRegistry: $registry);

        $countInFunc = $locker->processWithLock(
            LockData::create('some-resource'),
            fn (): int => $this->getRegistryLockCount($registry)
        );

        self::assertSame(1, $countInFunc);
        self::assertSame(0, $this->getRegistryLockCount($registry));
    }

    public function testProcessWithLockRemovesLockFromRegistryWhenFuncThrows(): void
    {
        $registry = new AcquiredLockRegistry();
        $locker = new Locker(new InMemoryStore(), acquiredLockRegistry: $registry);

        try {
            $locker->processWithLock(
                LockData::create('some-resource'),
                static fn () => throw new RuntimeException('Func failed')
            );

            self::fail(\sprintf('%s was not thrown', RuntimeException::class));
        } catch (RuntimeException) {
            self::assertSame(0, $this->getRegistryLockCount($registry));
        }
    }

    public function testProcessWithLockThrowsShouldRetryExceptionWithLockData(): void
    {
        $locker = new Locker(new InMemoryStore());
        $lock = $locker->createLock('some-resource');
        $lock->acquire();
        $lockData = LockData::create('some-resource', retry: true);

        try {
            $locker->processWithLock($lockData, static fn (): bool => true);

            self::fail(\sprintf('%s was not thrown', ShouldRetryException::class));
        } catch (ShouldRetryException $exception) {
            self::assertSame('Should retry "some-resource"', $exception->getMessage());
            self::assertSame($lockData, $exception->getLockData());
        } finally {
            $lock->release();
        }
    }

    private function getRegistryLockCount(AcquiredLockRegistry $registry): int
    {
        $locks = (new ReflectionProperty(AcquiredLockRegistry::class, 'locks'))->getValue($registry);
        self::assertInstanceOf(SplObjectStorage::class, $locks);

        return $locks->count();
    }
}
