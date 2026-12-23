<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Doctrine\Initializer;

use Doctrine\Persistence\ManagerRegistry;
use EonX\EasySwoole\Doctrine\Initializer\ManagerConnectionsInitializer;
use EonX\EasySwoole\Tests\Application\AbstractDatabaseServerTestCase;
use PDOException;

final class ManagerConnectionsInitializerTest extends AbstractDatabaseServerTestCase
{
    public function testItChecksConnectionAfterNotConnectedOne(): void
    {
        self::bootKernel(['environment' => 'several_managers']);
        /** @var \Doctrine\ORM\EntityManagerInterface $secondManager */
        $secondManager = self::getService(ManagerRegistry::class)->getManager('second');
        /** @var \Doctrine\DBAL\Connections\PrimaryReadReplicaConnection $secondConnection */
        $secondConnection = $secondManager->getConnection();
        $secondConnection->ensureConnectedToPrimary();

        self::getService(ManagerConnectionsInitializer::class)->initState();

        self::assertFalse(self::getEntityManager()->getConnection()->isConnected());
        self::assertFalse($secondConnection->isConnectedToPrimary());
    }

    public function testItClosesCompromisedConnection(): void
    {
        self::bootKernel(['environment' => 'mysql']);
        $connection = self::getEntityManager()->getConnection();

        /** @var \PDO $nativeConnection */
        $nativeConnection = $connection->getNativeConnection();

        try {
            $nativeConnection->exec('SHUTDOWN');
            self::fail('The connection must be compromised.');
        } catch (PDOException) {
        }

        self::getService(ManagerConnectionsInitializer::class)->initState();

        self::assertFalse($connection->isConnected());
        self::assertSame(5, $connection->fetchOne('SELECT 5'));
        /** @var \Monolog\Handler\TestHandler $handler */
        $handler = self::getService('app.test_handler');
        self::assertTrue($handler->hasDebugThatContains('Server shutdown in progress'));
    }

    public function testItConnectsToReplica(): void
    {
        self::bootKernel(['environment' => 'primary_replica']);
        /** @var \Doctrine\DBAL\Connections\PrimaryReadReplicaConnection $connection */
        $connection = self::getEntityManager()->getConnection();
        $connection->ensureConnectedToPrimary();

        self::getService(ManagerConnectionsInitializer::class)->initState();

        self::assertTrue($connection->isConnected());
        self::assertFalse($connection->isConnectedToPrimary());
    }

    public function testItDoesNotConnect(): void
    {
        self::bootKernel(['environment' => 'mysql']);

        self::getService(ManagerConnectionsInitializer::class)->initState();

        self::assertFalse(self::getEntityManager()->getConnection()->isConnected());
    }

    public function testItHasPriority(): void
    {
        $sut = new ManagerConnectionsInitializer(self::getService(ManagerRegistry::class), priority: 5);

        self::assertSame(5, $sut->getPriority());
    }

    public function testItKeepsHealthyConnection(): void
    {
        self::bootKernel(['environment' => 'mysql']);
        $connection = self::getEntityManager()->getConnection();
        $nativeConnection = $connection->getNativeConnection();

        self::getService(ManagerConnectionsInitializer::class)->initState();

        self::assertSame($nativeConnection, $connection->getNativeConnection());
    }
}
