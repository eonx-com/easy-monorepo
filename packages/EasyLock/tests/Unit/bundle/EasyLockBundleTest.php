<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Bundle;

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
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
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
        yield 'default config' => [
            null,
            LogLevel::WARNING,
        ];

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

    public function testLockContentionRetryFailsOnUnknownTransport(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Unknown transports "asinc" in "easy_lock.messenger.middleware.lock_contention_retry.transports".'
            . ' Known transports are "async", "messenger.transport.async".'
        );

        $this->getKernel([__DIR__ . '/../../Fixture/config/lock_contention_retry_unknown_transport.php']);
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

        self::assertSame(
            ['async'],
            $this->getPropertyValue($container->get(ProcessWithLockMiddleware::class), 'lockContentionRetryTransports')
        );
    }

    public function testLockContentionRetryIsWiredWhenEnabled(): void
    {
        $container = $this->getKernel([__DIR__ . '/../../Fixture/config/lock_contention_retry_enabled.php'])
            ->getContainer();

        $middleware = $container->get(ProcessWithLockMiddleware::class);

        $senderLocator = $this->getPropertyValue($middleware, 'senderLocator');
        self::assertInstanceOf(ContainerInterface::class, $senderLocator);
        self::assertInstanceOf(SenderStub::class, $senderLocator->get('async'));
        self::assertSame([], $this->getPropertyValue($middleware, 'lockContentionRetryExcludedStamps'));
        self::assertSame([], $this->getPropertyValue($middleware, 'lockContentionRetryTransports'));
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
