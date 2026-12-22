<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Doctrine\Closer;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyAsync\Doctrine\Closer\ConnectionCloser;
use EonX\EasyAsync\Tests\Stub\Decorator\ObjectManagerDecoratorStub;
use EonX\EasyAsync\Tests\Stub\Registry\ManagerRegistryStub;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;
use Monolog\Handler\TestHandler;
use Monolog\Logger;

final class ConnectionCloserTest extends AbstractUnitTestCase
{
    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/two_managers
     */
    public function testCloseClosesOnlyGivenManagers(): void
    {
        self::bootKernel(['environment' => 'two_managers']);
        $defaultConnection = self::getOpenConnection('default');
        $otherConnection = self::getOpenConnection('other');
        $sut = self::getService(ConnectionCloser::class);

        $sut->close(['other']);

        self::assertTrue($defaultConnection->isConnected());
        self::assertFalse($otherConnection->isConnected());
    }

    public function testCloseLogsWarningForUnsupportedManager(): void
    {
        $logHandler = new TestHandler();
        $registry = new ManagerRegistryStub([
            'some-manager' => new ObjectManagerDecoratorStub(self::getEntityManager()),
        ]);
        $sut = new ConnectionCloser($registry, new Logger('some-channel', [$logHandler]));

        $sut->close();

        self::assertCount(1, $logHandler->getRecords());
        self::assertTrue($logHandler->hasWarning(\sprintf(
            'Type "%s" for manager "some-manager" not supported by manager closer',
            ObjectManagerDecoratorStub::class
        )));
    }

    public function testCloseSuccessful(): void
    {
        $connection = self::getService(EntityManagerInterface::class)->getConnection();
        $connection->getDatabase();
        $sut = self::getService(ConnectionCloser::class);

        $sut->close();

        self::assertFalse($connection->isConnected());
    }

    private static function getOpenConnection(string $name): Connection
    {
        /** @var \Doctrine\DBAL\Connection $connection */
        $connection = self::getService(ManagerRegistry::class)->getConnection($name);
        $connection->executeQuery('SELECT 1');

        return $connection;
    }
}
