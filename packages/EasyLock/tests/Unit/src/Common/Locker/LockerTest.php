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
     * @see testProcessWithLockLimitsTtlToDeadlineWhenNotBlocking
     */
    public static function provideDeadlineData(): iterable
    {
        yield 'ttl longer than remaining time: limited' => [600.0, 60.0, 60.0];
        yield 'ttl shorter than remaining time: not changed' => [30.0, 60.0, 30.0];
        yield 'deadline in the past: minimum ttl' => [30.0, -10.0, 1.0];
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
        $store = new ConflictingStoreStub(1, 1);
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

    public function testProcessWithLockDoesNotKeepLockWhenTtlRefreshAfterAcquireFails(): void
    {
        $locker = new Locker(new LockFactory(new FailingOnceStoreStub(2)));
        $caughtException = null;
        $isClosureCalled = false;

        try {
            $locker->processWithLock(
                LockData::create('some-resource', blocking: true, deadline: \microtime(true) + 60),
                static function () use (&$isClosureCalled): void {
                    $isClosureCalled = true;
                }
            );
        } catch (LockAcquiringException $exception) {
            $caughtException = $exception;
        }

        $result = $locker->processWithLock(LockData::create('some-resource'), static fn(): string => 'result');

        self::assertInstanceOf(LockAcquiringException::class, $caughtException);
        self::assertFalse($isClosureCalled);
        self::assertSame('result', $result);
    }

    public function testProcessWithLockLimitsTtlToDeadlineAfterWait(): void
    {
        $store = new ConflictingStoreStub(1);
        $locker = new Locker(new LockFactory($store));

        $locker->processWithLock(
            LockData::create('some-resource', blocking: true, deadline: \microtime(true) + 60),
            static fn(): string => 'result'
        );

        $ttls = $store->getTtls();
        self::assertCount(2, $ttls);
        self::assertEqualsWithDelta(60.0, $ttls[0], 1.0);
        self::assertLessThan($ttls[0], $ttls[1]);
        self::assertEqualsWithDelta(60.0, $ttls[1], 5.0);
    }

    #[DataProvider('provideDeadlineData')]
    public function testProcessWithLockLimitsTtlToDeadlineWhenNotBlocking(
        float $ttl,
        float $remainingSeconds,
        float $expectedTtl,
    ): void {
        $store = new ConflictingStoreStub(0);
        $locker = new Locker(new LockFactory($store));

        $locker->processWithLock(
            LockData::create('some-resource', $ttl, deadline: \microtime(true) + $remainingSeconds),
            static fn(): string => 'result'
        );

        self::assertCount(1, $store->getTtls());
        self::assertEqualsWithDelta($expectedTtl, $store->getTtls()[0], 0.5);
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

    public function testProcessWithLockThrowsWhenKeyExpiresAgainAfterAllRetries(): void
    {
        $store = new ConflictingStoreStub(0, 20);
        $locker = new Locker(new LockFactory($store));

        try {
            $locker->processWithLock(
                LockData::create('some-resource', blocking: true),
                static fn(): string => 'result'
            );

            self::fail(\sprintf('%s was not thrown', LockAcquiringException::class));
        } catch (LockAcquiringException) {
            self::assertSame(11, $store->getSaveCallCount());
        }
    }

    public function testProcessWithLockThrowsWhenKeyExpiresAndNotBlocking(): void
    {
        $store = new ConflictingStoreStub(0, 1);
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
        self::assertSame([LockData::DEFAULT_TTL], $store->getTtls());
        self::assertTrue($locker->createLock('some-resource')->acquire());
    }
}
