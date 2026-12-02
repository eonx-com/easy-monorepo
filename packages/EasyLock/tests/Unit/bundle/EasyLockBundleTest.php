<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Bundle;

use EonX\EasyBatch\Messenger\Stamp\BatchItemStamp;
use EonX\EasyLock\Bundle\Enum\ConfigServiceId;
use EonX\EasyLock\Common\Locker\Locker;
use EonX\EasyLock\Common\Locker\LockerInterface;
use EonX\EasyLock\Common\Registry\AcquiredLockRegistry;
use EonX\EasyLock\Console\Listener\RefreshAcquiredLocksListener;
use EonX\EasyLock\Messenger\Middleware\ProcessWithLockMiddleware;
use EonX\EasyLock\Tests\Stub\Sender\SenderStub;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;
use Psr\Log\LogLevel;
use ReflectionProperty;
use stdClass;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Retry\MultiplierRetryStrategy;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;

final class EasyLockBundleTest extends AbstractSymfonyTestCase
{
    /**
     * @see testMessengerMiddlewareLockNotAcquiredLogLevel
     */
    public static function provideMessengerMiddlewareLockNotAcquiredLogLevelData(): iterable
    {
        yield 'default config' => [null, LogLevel::WARNING];

        yield 'custom log level' => [
            [__DIR__ . '/../../Fixture/config/lock_not_acquired_log_level_error.php'],
            LogLevel::ERROR,
        ];
    }

    /**
     * @see testSanity
     */
    public static function provideSanityData(): iterable
    {
        yield 'default config, no connection' => [null];

        yield 'in memory connection' => [[__DIR__ . '/../../Fixture/config/in_memory_connection.php']];
    }

    public function testLockContentionRetryIsDisabledByDefault(): void
    {
        $container = $this->getKernel()
            ->getContainer();

        $middleware = $container->get(ProcessWithLockMiddleware::class);

        self::assertNull($this->getPropertyValue($middleware, 'senderLocator'));
        self::assertNull($this->getPropertyValue($middleware, 'lockContentionRetryStrategy'));
        self::assertFalse($container->has(ConfigServiceId::MessengerLockContentionRetryStrategy->value));
    }

    public function testLockContentionRetryIsWiredOnlyForConfiguredTransports(): void
    {
        $container = $this->getKernel([__DIR__ . '/../../Fixture/config/lock_contention_retry_transports.php'])
            ->getContainer();

        $senderLocator = $this->getPropertyValue($container->get(ProcessWithLockMiddleware::class), 'senderLocator');

        self::assertInstanceOf(ContainerInterface::class, $senderLocator);
        self::assertTrue($senderLocator->has('async'));
        self::assertTrue($senderLocator->has('messenger.transport.async'));
        self::assertFalse($senderLocator->has('other'));
        self::assertFalse($senderLocator->has('messenger.transport.other'));
    }

    public function testLockContentionRetryIsWiredWhenEnabled(): void
    {
        $container = $this->getKernel([__DIR__ . '/../../Fixture/config/lock_contention_retry_enabled.php'])
            ->getContainer();

        $middleware = $container->get(ProcessWithLockMiddleware::class);

        $senderLocator = $this->getPropertyValue($middleware, 'senderLocator');
        self::assertInstanceOf(ContainerInterface::class, $senderLocator);
        self::assertInstanceOf(SenderStub::class, $senderLocator->get('async'));
        // Batch items of eonx-com/easy-batch are excluded by default
        self::assertSame(
            [BatchItemStamp::class],
            $this->getPropertyValue($middleware, 'lockContentionRetryExcludedStamps')
        );
        self::assertSame($senderLocator->get('async'), $senderLocator->get('messenger.transport.async'));
        $retryStrategy = $this->getPropertyValue($middleware, 'lockContentionRetryStrategy');
        self::assertInstanceOf(MultiplierRetryStrategy::class, $retryStrategy);
        // Delay is 2000 ms with multiplier 3 and no jitter, the maximum delay is 60000 ms
        self::assertSame(2000, $retryStrategy->getWaitingTime(new Envelope(new stdClass())));
        self::assertSame(
            18000,
            $retryStrategy->getWaitingTime(new Envelope(new stdClass(), [new RedeliveryStamp(2)]))
        );
        self::assertSame(
            60000,
            $retryStrategy->getWaitingTime(new Envelope(new stdClass(), [new RedeliveryStamp(4)]))
        );
        self::assertTrue($retryStrategy->isRetryable(new Envelope(new stdClass(), [new RedeliveryStamp(4)])));
        self::assertFalse($retryStrategy->isRetryable(new Envelope(new stdClass(), [new RedeliveryStamp(5)])));
    }

    public function testLockContentionRetryThrowsExceptionForUnknownTransport(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The transports "unknown" of the lock contention retry do not exist.');

        $this->getKernel([__DIR__ . '/../../Fixture/config/lock_contention_retry_unknown_transport.php'])
            ->getContainer();
    }

    public function testLockFactoryIsRegisteredAndSharedWithLocker(): void
    {
        $container = $this->getKernel()
            ->getContainer();

        $lockFactory = $container->get(ConfigServiceId::LockFactory->value);
        $locker = $container->get(LockerInterface::class);

        self::assertInstanceOf(LockFactory::class, $lockFactory);
        self::assertSame($lockFactory, (new ReflectionProperty(Locker::class, 'lockFactory'))->getValue($locker));
        self::assertSame(
            $container->get(ConfigServiceId::Store->value),
            (new ReflectionProperty(LockFactory::class, 'store'))->getValue($lockFactory)
        );
    }

    /**
     * @param string[]|null $configs
     */
    #[DataProvider('provideMessengerMiddlewareLockNotAcquiredLogLevelData')]
    public function testMessengerMiddlewareLockNotAcquiredLogLevel(?array $configs, string $expectedLogLevel): void
    {
        $middleware = $this->getKernel($configs)
            ->getContainer()
            ->get(ProcessWithLockMiddleware::class);

        self::assertInstanceOf(ProcessWithLockMiddleware::class, $middleware);
        self::assertSame(
            $expectedLogLevel,
            (new ReflectionProperty(ProcessWithLockMiddleware::class, 'lockNotAcquiredLogLevel'))->getValue($middleware)
        );
    }

    public function testRefreshLocksOnKeepaliveIsDisabledByDefault(): void
    {
        $container = $this->getKernel()
            ->getContainer();

        self::assertFalse($container->has(AcquiredLockRegistry::class));
        self::assertFalse($container->has(RefreshAcquiredLocksListener::class));
        self::assertNull($this->getPropertyValue($container->get(LockerInterface::class), 'acquiredLockRegistry'));
    }

    public function testRefreshLocksOnKeepaliveIsWiredWhenEnabled(): void
    {
        $container = $this->getKernel([__DIR__ . '/../../Fixture/config/refresh_locks_on_keepalive.php'])
            ->getContainer();

        $registry = $container->get(AcquiredLockRegistry::class);
        $listener = $container->get(RefreshAcquiredLocksListener::class);

        self::assertInstanceOf(AcquiredLockRegistry::class, $registry);
        self::assertInstanceOf(RefreshAcquiredLocksListener::class, $listener);
        self::assertSame($registry, $this->getPropertyValue($listener, 'acquiredLockRegistry'));
        self::assertSame(
            $registry,
            $this->getPropertyValue($container->get(LockerInterface::class), 'acquiredLockRegistry')
        );
    }

    /**
     * @param string[]|null $configs
     */
    #[DataProvider('provideSanityData')]
    public function testSanity(?array $configs = null): void
    {
        $container = $this->getKernel($configs)
            ->getContainer();

        self::assertInstanceOf(Locker::class, $container->get(LockerInterface::class));
    }

    private function getPropertyValue(?object $object, string $property): mixed
    {
        self::assertNotNull($object);

        return (new ReflectionProperty($object, $property))->getValue($object);
    }
}
