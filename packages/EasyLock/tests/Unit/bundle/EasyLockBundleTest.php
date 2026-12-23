<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Bundle;

use EonX\EasyLock\Common\ValueObject\LockData;
use EonX\EasyLock\Messenger\Stamp\LockNotAcquiredStamp;
use EonX\EasyLock\Tests\Stub\Message\WithLockDataMessageStub;
use EonX\EasyLock\Tests\Stub\Middleware\HandlerMiddlewareStub;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;
use Monolog\Level;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\ConsumedByWorkerStamp;

final class EasyLockBundleTest extends AbstractUnitTestCase
{
    private const string LOCK_COUNT_SQL = 'SELECT COUNT(*) FROM lock_keys';

    private const string LOCK_TABLE_COUNT_SQL = "SELECT COUNT(*) FROM sqlite_master WHERE name = 'lock_keys'";

    /**
     * @see testLockIsStoredInDatabaseOfConnection
     */
    public static function provideConnections(): iterable
    {
        yield 'default' => ['test', 'default', 'other'];

        /**
         * @see packages/EasyLock/tests/Fixture/app/config/packages/connection_alias
         */
        yield 'alias' => ['connection_alias', 'default', 'other'];

        /**
         * @see packages/EasyLock/tests/Fixture/app/config/packages/other_connection
         */
        yield 'custom' => ['other_connection', 'other', 'default'];
    }

    /**
     * @see testBootKernelThrowsExceptionWhenConfigIsInvalid
     */
    public static function provideInvalidConfigs(): iterable
    {
        /**
         * @see packages/EasyLock/tests/Fixture/app/config/packages/invalid_connection
         */
        yield 'connection' => ['invalid_connection', 'Invalid type for path "easy_lock.connection"'];

        /**
         * @see packages/EasyLock/tests/Fixture/app/config/packages/invalid_log_level
         */
        yield 'lock not acquired log level' => [
            'invalid_log_level',
            'The value "some-level" is not allowed for path'
            . ' "easy_lock.messenger.middleware.lock_not_acquired_log_level"',
        ];
    }

    /**
     * @see testMessageIsNotHandledAndIsLoggedWhenLockIsNotAcquired
     */
    public static function provideLogLevels(): iterable
    {
        yield 'default' => ['test', Level::Warning];

        /**
         * @see packages/EasyLock/tests/Fixture/app/config/packages/log_level_error
         */
        yield 'custom' => ['log_level_error', Level::Error];
    }

    #[DataProvider('provideInvalidConfigs')]
    public function testBootKernelThrowsExceptionWhenConfigIsInvalid(string $environment, string $message): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage($message);

        self::bootKernel([
            'environment' => $environment,
        ]);
    }

    public function testLockFactoryLogsToLockChannel(): void
    {
        self::getLocker()->createLock('some-resource')->acquire();

        /** @var \Monolog\Handler\TestHandler $logHandler */
        $logHandler = self::getService('monolog.handler.test');
        $channels = [];
        foreach ($logHandler->getRecords() as $record) {
            if (\str_starts_with($record->message, 'Successfully acquired')) {
                $channels[] = $record->channel;
            }
        }
        self::assertSame(['lock'], $channels);
    }

    /**
     * @see packages/EasyLock/tests/Fixture/app/config/packages/connection_not_found
     */
    public function testLockIsNotStoredInDatabaseWhenConnectionIsNotFound(): void
    {
        self::bootKernel([
            'environment' => 'connection_not_found',
        ]);
        $resource = \uniqid('some-resource-', true);

        $result = self::getLocker()->processWithLock(
            LockData::create($resource),
            static fn(): bool => self::getLocker()->createLock($resource)->acquire()
        );

        self::assertFalse($result);
        self::assertSame(0, $this->fetchCount('default', self::LOCK_TABLE_COUNT_SQL));
    }

    #[DataProvider('provideConnections')]
    public function testLockIsStoredInDatabaseOfConnection(
        string $environment,
        string $expectedConnection,
        string $unusedConnection,
    ): void {
        self::bootKernel([
            'environment' => $environment,
        ]);

        $result = self::getLocker()->processWithLock(
            LockData::create('some-resource'),
            fn(): mixed => $this->fetchCount($expectedConnection, self::LOCK_COUNT_SQL)
        );

        self::assertSame(1, $result);
        self::assertSame(0, $this->fetchCount($unusedConnection, self::LOCK_TABLE_COUNT_SQL));
    }

    public function testLockerLocksResourceWhenDoctrineBundleIsDisabled(): void
    {
        self::bootKernel([
            'environment' => 'doctrine_bundle_disabled',
        ]);
        $resource = \uniqid('some-resource-', true);

        $result = self::getLocker()->processWithLock(
            LockData::create($resource),
            static fn(): bool => self::getLocker()->createLock($resource)->acquire()
        );

        self::assertFalse($result);
    }

    public function testLockerUsesRegisteredLockFactory(): void
    {
        /** @var \Symfony\Component\Lock\LockFactory $lockFactory */
        $lockFactory = self::getService('test.lock_factory');

        $result = self::getLocker()->processWithLock(
            LockData::create('some-resource'),
            static fn(): bool => $lockFactory->createLock('some-resource')
                ->acquire()
        );

        self::assertFalse($result);
    }

    /**
     * @see packages/EasyLock/tests/Fixture/app/config/packages/messenger_middleware_in_app_config
     */
    public function testMessageIsHandledWhenMessengerMiddlewareIsInAppConfig(): void
    {
        self::bootKernel([
            'environment' => 'messenger_middleware_in_app_config',
        ]);

        $result = self::getService(MessageBusInterface::class)->dispatch($this->createEnvelope());

        self::assertSame(1, self::getService(HandlerMiddlewareStub::class)->getHandleCallCount());
        self::assertNull($result->last(LockNotAcquiredStamp::class));
    }

    /**
     * @see packages/EasyLock/tests/Fixture/app/config/services_custom_message_bus.php
     */
    public function testMessageIsHandledWithoutLockByCustomMessageBus(): void
    {
        self::bootKernel([
            'environment' => 'custom_message_bus',
        ]);
        /** @var \Symfony\Component\Messenger\MessageBusInterface $messageBus */
        $messageBus = self::getService('test.custom_message_bus');
        $lock = self::getLocker()->createLock('some-resource');
        $lock->acquire();

        $messageBus->dispatch($this->createEnvelope());

        self::assertSame(1, self::getService(HandlerMiddlewareStub::class)->getHandleCallCount());
    }

    /**
     * @see packages/EasyLock/tests/Fixture/app/config/packages/messenger_middleware_disabled
     */
    public function testMessageIsHandledWithoutLockWhenMessengerMiddlewareIsDisabled(): void
    {
        self::bootKernel([
            'environment' => 'messenger_middleware_disabled',
        ]);
        $lock = self::getLocker()->createLock('some-resource');
        $lock->acquire();

        self::getService(MessageBusInterface::class)->dispatch($this->createEnvelope());

        self::assertSame(1, self::getService(HandlerMiddlewareStub::class)->getHandleCallCount());
    }

    #[DataProvider('provideLogLevels')]
    public function testMessageIsNotHandledAndIsLoggedWhenLockIsNotAcquired(
        string $environment,
        Level $expectedLevel,
    ): void {
        self::bootKernel([
            'environment' => $environment,
        ]);
        $lock = self::getLocker()->createLock('some-resource');
        $lock->acquire();

        $result = self::getService(MessageBusInterface::class)->dispatch($this->createEnvelope());

        self::assertSame(0, self::getService(HandlerMiddlewareStub::class)->getHandleCallCount());
        self::assertNotNull($result->last(LockNotAcquiredStamp::class));
        /** @var \Monolog\Handler\TestHandler $logHandler */
        $logHandler = self::getService('monolog.handler.test');
        $records = $logHandler->getRecords();
        $record = \end($records);
        self::assertNotFalse($record);
        self::assertStringContainsString('the lock "some-resource" is already acquired', $record->message);
        self::assertSame($expectedLevel, $record->level);
        self::assertSame('lock', $record->channel);
    }

    private function createEnvelope(): Envelope
    {
        return new Envelope(
            new WithLockDataMessageStub(LockData::create('some-resource')),
            [new ConsumedByWorkerStamp()]
        );
    }

    private function fetchCount(string $connectionName, string $sql): mixed
    {
        /** @var \Doctrine\DBAL\Connection $connection */
        $connection = self::getService(\sprintf('doctrine.dbal.%s_connection', $connectionName));

        return $connection->fetchOne($sql);
    }
}
