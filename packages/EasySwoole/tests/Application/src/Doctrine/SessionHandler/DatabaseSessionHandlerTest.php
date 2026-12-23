<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Doctrine\SessionHandler;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Connections\PrimaryReadReplicaConnection;
use EonX\EasySwoole\Doctrine\SessionHandler\DatabaseSessionHandler;
use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;
use PDO;
use Symfony\Component\HttpFoundation\Session\Storage\Handler\PdoSessionHandler;

final class DatabaseSessionHandlerTest extends AbstractApplicationTestCase
{
    private const array OPTIONS = [
        'db_table' => 'some_sessions',
    ];

    public function testItDestroysSession(): void
    {
        $sut = $this->createHandler();
        self::writeSession($sut, 'some-id', 'some-data');
        $sut->open('', 'some-name');

        $result = $sut->destroy('some-id');

        self::assertTrue($result);
        self::assertTrue($sut->close());
        self::assertSame([], self::getSessions());
    }

    public function testItRemovesExpiredSessions(): void
    {
        $sut = $this->createHandler();
        self::writeSession($sut, 'some-id', 'some-data');
        self::getEntityManager()->getConnection()
            ->executeStatement('UPDATE some_sessions SET sess_lifetime = 1');
        $sut->open('', 'some-name');

        $result = $sut->gc(0);

        self::assertSame(0, $result);
        self::assertTrue($sut->close());
        self::assertSame([], self::getSessions());
    }

    public function testItUpdatesTimestamp(): void
    {
        $sut = $this->createHandler();
        self::writeSession($sut, 'some-id', 'some-data');
        $connection = self::getEntityManager()->getConnection();
        $connection->executeStatement('UPDATE some_sessions SET sess_time = 1');
        $startTime = \time();
        $sut->open('', 'some-name');
        $isValid = $sut->validateId('some-id');

        $result = $sut->updateTimestamp('some-id', 'some-data');

        $sut->close();
        self::assertTrue($result);
        self::assertTrue($isValid);
        self::assertGreaterThanOrEqual($startTime, $connection->fetchOne('SELECT sess_time FROM some_sessions'));
    }

    public function testItUsesNewConnectionAfterReset(): void
    {
        $sut = $this->createHandler();
        self::writeSession($sut, 'some-id', 'some-data');
        $connection = self::getEntityManager()->getConnection();
        // An in-memory database is lost with its connection
        $connection->close();
        self::createTable($connection);

        $sut->reset();

        $sut->open('', 'some-name');
        self::assertSame('', $sut->read('some-id'));
        $sut->close();
    }

    public function testItWritesSession(): void
    {
        $sut = $this->createHandler();

        self::writeSession($sut, 'some-id', 'some-data');

        self::assertSame(['some-id'], self::getSessions());
        $sut->open('', 'some-name');
        self::assertSame('some-data', $sut->read('some-id'));
        $sut->close();
    }

    public function testItWritesSessionToPrimaryAndRestoresReplica(): void
    {
        $sut = $this->createHandler('primary_replica');
        /** @var \Doctrine\DBAL\Connections\PrimaryReadReplicaConnection $connection */
        $connection = self::getEntityManager()->getConnection();
        $connection->ensureConnectedToReplica();

        self::writeSession($sut, 'some-id', 'some-data');

        self::assertFalse($connection->isConnectedToPrimary());
        $connection->ensureConnectedToPrimary();
        self::assertSame(['some-id'], self::getSessions());
    }

    private static function createTable(Connection $connection): void
    {
        if ($connection instanceof PrimaryReadReplicaConnection) {
            $connection->ensureConnectedToPrimary();
        }

        $pdo = $connection->getNativeConnection();
        self::assertInstanceOf(PDO::class, $pdo);
        new PdoSessionHandler($pdo, self::OPTIONS)
            ->createTable();
    }

    /**
     * @return string[]
     */
    private static function getSessions(): array
    {
        /** @var string[] $result */
        $result = self::getEntityManager()->getConnection()
            ->fetchFirstColumn('SELECT sess_id FROM some_sessions');

        return $result;
    }

    private static function writeSession(DatabaseSessionHandler $handler, string $id, string $data): void
    {
        $handler->open('', 'some-name');
        $handler->read($id);
        $handler->write($id, $data);
        $handler->close();
    }

    private function createHandler(string $environment = 'test'): DatabaseSessionHandler
    {
        self::bootKernel(['environment' => $environment]);
        self::createTable(self::getEntityManager()->getConnection());

        return new DatabaseSessionHandler(self::getEntityManager(), self::OPTIONS);
    }
}
