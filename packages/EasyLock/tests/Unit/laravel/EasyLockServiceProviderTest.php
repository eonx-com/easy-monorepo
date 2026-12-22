<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Laravel;

use Doctrine\DBAL\DriverManager;
use EonX\EasyLock\Bundle\Enum\ConfigServiceId;
use EonX\EasyLock\Common\Locker\LockerInterface;
use EonX\EasyLock\Common\ValueObject\LockData;
use EonX\EasyLock\Tests\Stub\Factory\LockFactoryStub;
use EonX\EasyLock\Tests\Stub\Logger\LoggerStub;
use EonX\EasyLogging\Bundle\Enum\BundleParam as EasyLoggingBundleParam;
use EonX\EasyLogging\Factory\LoggerFactoryInterface;
use EonX\EasyLogging\Laravel\EasyLoggingServiceProvider;
use EonX\EasyUtils\Laravel\EasyUtilsServiceProvider;
use Monolog\Handler\TestHandler;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Psr\Log\LoggerInterface;
use Symfony\Component\Lock\Store\InMemoryStore;

final class EasyLockServiceProviderTest extends AbstractLaravelTestCase
{
    public function testLockFactoryIsSharedInstance(): void
    {
        $app = $this->getApp();

        $result = $app->make(ConfigServiceId::LockFactory->value);

        self::assertSame($result, $app->make(ConfigServiceId::LockFactory->value));
    }

    public function testLockFactoryLogsToLockChannelWhenEasyLoggingIsInstalled(): void
    {
        $app = $this->getApp([EasyUtilsServiceProvider::class, EasyLoggingServiceProvider::class]);
        /** @var \Monolog\Logger $logger */
        $logger = $app->make(LoggerFactoryInterface::class)
            ->create('lock');
        $logHandler = new TestHandler();
        $logger->pushHandler($logHandler);

        $app->make(LockerInterface::class)
            ->createLock(\uniqid('some-resource-', true))
            ->acquire();

        $record = $logHandler->getRecords()[0] ?? null;
        self::assertNotNull($record);
        self::assertSame('Successfully acquired the "{resource}" lock.', $record->message);
        self::assertSame('lock', $record->channel);
    }

    #[RunInSeparateProcess]
    public function testLockFactoryLogsToRegisteredLoggerWhenEasyLoggingIsNotInstalled(): void
    {
        self::hideClass(EasyLoggingBundleParam::class);
        $app = $this->getApp();
        $logger = new LoggerStub();
        $app->instance(LoggerInterface::class, $logger);

        $app->make(LockerInterface::class)
            ->createLock(\uniqid('some-resource-', true))
            ->acquire();

        self::assertSame('Successfully acquired the "{resource}" lock.', $logger->getRecords()[0]['message'] ?? null);
    }

    public function testLockIsStoredInDatabaseWhenConnectionIsRegistered(): void
    {
        $app = $this->getApp();
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);
        $app->instance(ConfigServiceId::Connection->value, $connection);

        $result = $app->make(LockerInterface::class)
            ->processWithLock(
                LockData::create('some-resource'),
                static fn(): mixed => $connection->fetchOne('SELECT COUNT(*) FROM lock_keys')
            );

        self::assertSame(1, $result);
    }

    public function testLockerIsSharedInstance(): void
    {
        $app = $this->getApp();

        $result = $app->make(LockerInterface::class);

        self::assertSame($result, $app->make(LockerInterface::class));
    }

    public function testLockerLocksResourceWhenConnectionIsNotRegistered(): void
    {
        $app = $this->getApp();
        $resource = \uniqid('some-resource-', true);

        $result = $app->make(LockerInterface::class)
            ->processWithLock(
                LockData::create($resource),
                static fn(): bool => $app->make(ConfigServiceId::LockFactory->value)
                    ->createLock($resource)
                    ->acquire()
            );

        self::assertFalse($result);
    }

    public function testLockerUsesRegisteredLockFactory(): void
    {
        $app = $this->getApp();
        $lockFactory = new LockFactoryStub(new InMemoryStore());
        $app->instance(ConfigServiceId::LockFactory->value, $lockFactory);

        $app->make(LockerInterface::class)
            ->createLock('some-resource');

        self::assertSame(1, $lockFactory->getCreateLockCallCount());
    }
}
