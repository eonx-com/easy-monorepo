<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Common\Locker;

use Doctrine\DBAL\Driver\PDO\Exception as PdoDriverException;
use EonX\EasyAsync\Common\Exception\ShouldKillWorkerExceptionInterface;
use EonX\EasyLock\Common\Exception\LockAcquiringException;
use EonX\EasyLock\Common\Exception\ShouldRetryException;
use EonX\EasyLock\Common\Locker\Locker;
use EonX\EasyLock\Common\ValueObject\LockData;
use EonX\EasyLock\Tests\Fixture\App\Processor\WithLockProcessor;
use EonX\EasyLock\Tests\Stub\Factory\NoAutoReleaseLockFactoryStub;
use EonX\EasyLock\Tests\Stub\Message\WithLockDataMessageStub;
use EonX\EasyLock\Tests\Stub\Store\FailingStoreStub;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyTest\Common\Trait\ExceptionTrait;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RuntimeException;
use Symfony\Component\Lock\Exception\LockAcquiringException as BaseLockAcquiringException;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\DoctrineDbalStore;
use Symfony\Component\Lock\Store\InMemoryStore;
use Throwable;

final class ProcessWithLockLockerTest extends AbstractUnitTestCase
{
    use ExceptionTrait;

    /**
     * @see testProcessWithLockRethrowsExceptionWhenStoreFails
     */
    public static function provideStoreExceptions(): iterable
    {
        yield 'not a driver exception' => [new RuntimeException('some-message')];

        yield 'driver exception with a code' => [PdoDriverException::new(new PDOException('some-message', 1))];
    }

    /**
     * @see testProcessWithLockUsesTtlOfLockData
     */
    public static function provideTtls(): iterable
    {
        yield 'default' => [null, 300.0];

        yield 'custom' => [120.0, 120.0];
    }

    public function testProcessWithLockKeepsLockUntilClosureReturns(): void
    {
        $isLockAcquiredInClosure = null;
        $sut = $this->createLockerWithoutAutoRelease();

        $result = $sut->processWithLock(
            LockData::create('some-resource'),
            static function () use (&$isLockAcquiredInClosure, $sut): string {
                $isLockAcquiredInClosure = $sut->createLock('some-resource')
                    ->acquire();

                return 'some-result';
            }
        );

        self::assertSame('some-result', $result);
        self::assertFalse($isLockAcquiredInClosure);
        self::assertTrue($sut->createLock('some-resource')->acquire());
    }

    public function testProcessWithLockOfTraitLocksResourceOfLockData(): void
    {
        $isLockAcquiredInClosure = null;
        $sut = self::getService(WithLockProcessor::class);

        $result = $sut->process(
            new WithLockDataMessageStub(LockData::create('some-resource')),
            static function () use (&$isLockAcquiredInClosure): string {
                $isLockAcquiredInClosure = self::getLocker()->createLock('some-resource')->acquire();

                return 'some-result';
            }
        );

        self::assertSame('some-result', $result);
        self::assertFalse($isLockAcquiredInClosure);
    }

    public function testProcessWithLockReleasesLockWhenClosureThrowsException(): void
    {
        $exception = new RuntimeException('some-message');
        $sut = $this->createLockerWithoutAutoRelease();

        $this->safeCall(
            static fn(): mixed => $sut->processWithLock(
                LockData::create('some-resource'),
                static fn(): never => throw $exception
            )
        );

        $this->assertThrownException(RuntimeException::class);
        self::assertSame($exception, $this->thrownException);
        self::assertTrue($sut->createLock('some-resource')->acquire());
    }

    #[RunInSeparateProcess]
    public function testProcessWithLockRethrowsExceptionWhenEasyAsyncIsNotInstalled(): void
    {
        self::hideClass(ShouldKillWorkerExceptionInterface::class);
        $driverException = PdoDriverException::new(new PDOException('some-message'));

        $this->processWithFailingStore($driverException);

        $this->assertThrownException(
            BaseLockAcquiringException::class,
            previousException: PdoDriverException::class
        );
        self::assertSame($driverException, $this->thrownException->getPrevious());
    }

    #[DataProvider('provideStoreExceptions')]
    public function testProcessWithLockRethrowsExceptionWhenStoreFails(Throwable $storeException): void
    {
        $this->processWithFailingStore($storeException);

        $this->assertThrownException(
            BaseLockAcquiringException::class,
            previousException: $storeException::class
        );
        self::assertSame($storeException, $this->thrownException->getPrevious());
    }

    public function testProcessWithLockThrowsKillWorkerExceptionWhenStoreFailsWithDriverExceptionWithoutCode(): void
    {
        $driverException = PdoDriverException::new(new PDOException('some-message'));

        $this->processWithFailingStore($driverException);

        $this->assertThrownException(
            LockAcquiringException::class,
            previousException: PdoDriverException::class,
            expectedMessage: 'Failed to acquire the "some-resource" lock.'
        );
        self::assertInstanceOf(ShouldKillWorkerExceptionInterface::class, $this->thrownException);
        self::assertSame($driverException, $this->thrownException->getPrevious());
    }

    public function testProcessWithLockThrowsShouldRetryExceptionWithResourceWhenLockIsNotAcquired(): void
    {
        $sut = self::getLocker();
        $lock = $sut->createLock('some-resource');
        $lock->acquire();
        $this->expectException(ShouldRetryException::class);
        $this->expectExceptionMessage('Should retry "some-resource"');

        $sut->processWithLock(LockData::create('some-resource', retry: true), static fn(): null => null);
    }

    #[DataProvider('provideTtls')]
    public function testProcessWithLockUsesTtlOfLockData(?float $ttl, float $expectedTtl): void
    {
        /** @var \Doctrine\DBAL\Connection $connection */
        $connection = self::getService('doctrine.dbal.default_connection');

        $sut = new Locker(new LockFactory(new DoctrineDbalStore($connection, initialTtl: 60)));

        $expiration = $sut->processWithLock(
            LockData::create('some-resource', $ttl),
            static fn(): mixed => $connection->fetchOne('SELECT key_expiration FROM lock_keys')
        );

        self::assertIsNumeric($expiration);
        self::assertEqualsWithDelta($expectedTtl, (float) $expiration - \microtime(true), 10.0);
    }

    private function createLockerWithoutAutoRelease(): Locker
    {
        return new Locker(new NoAutoReleaseLockFactoryStub(new InMemoryStore()));
    }

    private function processWithFailingStore(Throwable $storeException): void
    {
        $sut = new Locker(new LockFactory(new FailingStoreStub($storeException)));

        $this->safeCall(
            static fn(): mixed => $sut->processWithLock(LockData::create('some-resource'), static fn(): null => null)
        );
    }
}
