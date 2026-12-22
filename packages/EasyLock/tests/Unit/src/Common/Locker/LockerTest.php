<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Common\Locker;

use EonX\EasyLock\Common\Exception\ShouldRetryException;
use EonX\EasyLock\Common\Locker\Locker;
use EonX\EasyLock\Common\ValueObject\LockData;
use EonX\EasyLock\Tests\Stub\Factory\LockFactoryStub;
use EonX\EasyLock\Tests\Stub\Store\ConflictingStoreStub;
use EonX\EasyLock\Tests\Stub\Store\FailingOnceStoreStub;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Lock\Exception\LockAcquiringException;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;

final class LockerTest extends AbstractUnitTestCase
{
    /**
     * @see testProcessWithLockDoesNotKeepLockWhenAcquiringFails
     */
    public static function provideBlockingData(): iterable
    {
        yield 'blocking disabled' => [false];
        yield 'blocking enabled' => [true];
    }

    /**
     * @see testProcessWithLockWaitsForBusyLockWhenBlocking
     */
    public static function provideRetryData(): iterable
    {
        yield 'retry disabled' => [false];
        yield 'retry enabled' => [true];
    }

    public function testCreateLockUsesGivenLockFactory(): void
    {
        $store = new InMemoryStore();
        $lockFactory = new LockFactoryStub($store);
        $locker = new Locker($lockFactory);

        $lock = $locker->createLock('some-resource');

        self::assertSame(1, $lockFactory->getCreateLockCallCount());
        self::assertTrue($lock->acquire());

        $lock->release();
    }

    public function testProcessWithLockContinuesToWaitWhenKeyExpiresDuringWait(): void
    {
        $store = new ConflictingStoreStub(1, 0.05);
        $locker = new Locker(new LockFactory($store));

        $result = $locker->processWithLock(
            LockData::create('some-resource', blocking: true),
            static fn(): string => 'result'
        );

        self::assertSame('result', $result);
        self::assertSame(3, $store->getSaveCallCount());
    }

    #[DataProvider('provideBlockingData')]
    public function testProcessWithLockDoesNotKeepLockWhenAcquiringFails(bool $blocking): void
    {
        $locker = new Locker(new LockFactory(new FailingOnceStoreStub()));
        $caughtException = null;

        try {
            $locker->processWithLock(
                LockData::create('some-resource', blocking: $blocking),
                static fn(): string => 'result'
            );
        } catch (LockAcquiringException $exception) {
            $caughtException = $exception;
        }

        $result = $locker->processWithLock(LockData::create('some-resource'), static fn(): string => 'result');

        self::assertInstanceOf(LockAcquiringException::class, $caughtException);
        self::assertSame('result', $result);
    }

    public function testProcessWithLockReleasesBlockingLockWhenClosureThrows(): void
    {
        $locker = new Locker(new LockFactory(new InMemoryStore()));

        try {
            $locker->processWithLock(
                LockData::create('some-resource', blocking: true),
                static fn(): never => throw new RuntimeException('Failure')
            );

            self::fail(\sprintf('%s was not thrown', RuntimeException::class));
        } catch (RuntimeException $exception) {
            self::assertSame('Failure', $exception->getMessage());
        }

        self::assertTrue($locker->createLock('some-resource')->acquire());
    }

    public function testProcessWithLockReturnsNullForBusyLockWhenNotBlocking(): void
    {
        $store = new ConflictingStoreStub(1);
        $locker = new Locker(new LockFactory($store));

        $result = $locker->processWithLock(LockData::create('some-resource'), static fn(): string => 'result');

        self::assertNull($result);
        self::assertSame(1, $store->getSaveCallCount());
    }

    public function testProcessWithLockThrowsShouldRetryExceptionForBusyLockWhenNotBlocking(): void
    {
        $locker = new Locker(new LockFactory(new ConflictingStoreStub(1)));
        $this->expectException(ShouldRetryException::class);

        $locker->processWithLock(LockData::create('some-resource', retry: true), static fn(): string => 'result');
    }

    public function testProcessWithLockThrowsWhenKeyExpiresAndNotBlocking(): void
    {
        $store = new ConflictingStoreStub(0, 0.0);
        $locker = new Locker(new LockFactory($store));

        try {
            $locker->processWithLock(LockData::create('some-resource'), static fn(): string => 'result');

            self::fail(\sprintf('%s was not thrown', LockAcquiringException::class));
        } catch (LockAcquiringException) {
            self::assertSame(1, $store->getSaveCallCount());
        }
    }

    #[DataProvider('provideRetryData')]
    public function testProcessWithLockWaitsForBusyLockWhenBlocking(bool $retry): void
    {
        $store = new ConflictingStoreStub(2);
        $locker = new Locker(new LockFactory($store));

        $result = $locker->processWithLock(
            LockData::create('some-resource', retry: $retry, blocking: true),
            static fn(): string => 'result'
        );

        self::assertSame('result', $result);
        self::assertSame(3, $store->getSaveCallCount());
        self::assertTrue($locker->createLock('some-resource')->acquire());
    }
}
