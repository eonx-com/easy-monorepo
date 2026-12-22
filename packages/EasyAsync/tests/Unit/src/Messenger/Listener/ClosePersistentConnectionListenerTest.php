<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Messenger\Listener;

use Doctrine\DBAL\Connection;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Worker;

/**
 * @see packages/EasyAsync/tests/Fixture/app/config/packages/no_idle_time
 */
final class ClosePersistentConnectionListenerTest extends AbstractUnitTestCase
{
    public function testConnectionIsClosedAgainAfterWorkerProcessedMessage(): void
    {
        self::bootKernel(['environment' => 'no_idle_time']);
        self::dispatchWorkerRunningEvent(isWorkerIdle: true);
        self::dispatchWorkerRunningEvent(isWorkerIdle: false);
        $connection = self::getOpenConnection();

        self::dispatchWorkerRunningEvent(isWorkerIdle: true);

        self::assertFalse($connection->isConnected());
    }

    public function testConnectionIsClosedOnceWhileWorkerIsIdle(): void
    {
        self::bootKernel(['environment' => 'no_idle_time']);
        self::dispatchWorkerRunningEvent(isWorkerIdle: true);
        $connection = self::getOpenConnection();

        self::dispatchWorkerRunningEvent(isWorkerIdle: true);

        self::assertTrue($connection->isConnected());
    }

    public function testConnectionIsClosedWhenWorkerReachesMaxIdleTime(): void
    {
        self::bootKernel(['environment' => 'no_idle_time']);
        $connection = self::getOpenConnection();

        self::dispatchWorkerRunningEvent(isWorkerIdle: true);

        self::assertFalse($connection->isConnected());
    }

    public function testConnectionStaysOpenBeforeDefaultMaxIdleTime(): void
    {
        self::bootKernel();
        $connection = self::getOpenConnection();

        self::dispatchWorkerRunningEvent(isWorkerIdle: true);

        self::assertTrue($connection->isConnected());
    }

    public function testConnectionStaysOpenWhenWorkerProcessesMessages(): void
    {
        self::bootKernel(['environment' => 'no_idle_time']);
        $connection = self::getOpenConnection();

        self::dispatchWorkerRunningEvent(isWorkerIdle: false);

        self::assertTrue($connection->isConnected());
    }

    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/short_idle_time
     */
    public function testIdleTimeStartsAgainAfterWorkerProcessedMessage(): void
    {
        self::bootKernel(['environment' => 'short_idle_time']);
        $connection = self::getOpenConnection();
        self::dispatchWorkerRunningEvent(isWorkerIdle: true);
        \usleep(600_000);
        self::dispatchWorkerRunningEvent(isWorkerIdle: false);

        self::dispatchWorkerRunningEvent(isWorkerIdle: true);

        self::assertTrue($connection->isConnected());
    }

    private static function dispatchWorkerRunningEvent(bool $isWorkerIdle): void
    {
        $worker = new Worker([], self::getService(MessageBusInterface::class));

        self::getService(EventDispatcherInterface::class)->dispatch(new WorkerRunningEvent($worker, $isWorkerIdle));
    }

    private static function getOpenConnection(): Connection
    {
        $connection = self::getEntityManager()->getConnection();
        $connection->executeQuery('SELECT 1');

        return $connection;
    }
}
