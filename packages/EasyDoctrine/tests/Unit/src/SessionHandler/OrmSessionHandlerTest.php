<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\SessionHandler;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Doctrine\DBAL\Connections\PrimaryReadReplicaConnection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\ORM\EntityManager;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Persistence\ObjectManagerDecorator;
use EonX\EasyDoctrine\SessionHandler\OrmSessionHandler;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use RuntimeException;
use Symfony\Component\DependencyInjection\Container;

final class OrmSessionHandlerTest extends AbstractUnitTestCase
{
    /**
     * @see testGetTableNameReturnsTableOfPdoSessionHandlerByDefault
     */
    public static function provideOptionsWithoutTableName(): iterable
    {
        yield 'No options' => [
            'options' => null,
        ];

        yield 'Null table name' => [
            'options' => ['db_table' => null],
        ];
    }

    public function testDestroyRemovesSession(): void
    {
        $sessionHandler = self::createSessionHandler();
        self::writeSession($sessionHandler, 'some-id', 'some-data');

        $sessionHandler->open('', 'some-session');
        $result = $sessionHandler->destroy('some-id');
        $sessionHandler->close();

        self::assertTrue($result);
        self::assertSame([], self::fetchSessions());
    }

    public function testGcRemovesExpiredSessionsOnly(): void
    {
        $sessionHandler = self::createSessionHandler();
        self::writeSession($sessionHandler, 'some-id', 'some-data');
        self::writeSession($sessionHandler, 'some-expired-id', 'some-expired-data');
        self::getEntityManager()->getConnection()
            ->update('app_sessions', ['app_session_lifetime' => 1], ['app_session_id' => 'some-expired-id']);

        $sessionHandler->open('', 'some-session');
        $sessionHandler->gc(1);
        $sessionHandler->close();

        self::assertSame(['some-id' => 'some-data'], self::fetchSessions());
    }

    public function testGetConnectionReturnsConnectionOfDefaultManagerByDefault(): void
    {
        self::bootKernel(['environment' => 'orm_session_handler']);
        $managerRegistry = self::getManagerRegistry();
        $sessionHandler = new OrmSessionHandler($managerRegistry);

        $result = $sessionHandler->getConnection();

        self::assertSame($managerRegistry->getConnection('default'), $result);
    }

    public function testGetConnectionReturnsConnectionOfGivenManager(): void
    {
        self::bootKernel(['environment' => 'orm_session_handler']);
        $managerRegistry = self::getManagerRegistry();
        $sessionHandler = new OrmSessionHandler($managerRegistry, 'other');

        $result = $sessionHandler->getConnection();

        self::assertSame($managerRegistry->getConnection('other'), $result);
    }

    public function testGetConnectionThrowsExceptionWhenManagerIsNotEntityManager(): void
    {
        $objectManager = new class extends ObjectManagerDecorator {
            // No body needed
        };
        $sessionHandler = new OrmSessionHandler(self::createManagerRegistry($objectManager));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Manager "some-manager" is not an instance of EntityManagerInterface.');

        $sessionHandler->getConnection();
    }

    #[DataProvider('provideOptionsWithoutTableName')]
    public function testGetTableNameReturnsTableOfPdoSessionHandlerByDefault(?array $options): void
    {
        self::bootKernel();
        /** @var \Doctrine\Persistence\ManagerRegistry $managerRegistry */
        $managerRegistry = self::getService(ManagerRegistry::class);
        $sessionHandler = new OrmSessionHandler($managerRegistry, options: $options);

        $result = $sessionHandler->getTableName();

        self::assertSame('sessions', $result);
        self::assertTrue($sessionHandler->configureSchema(new Schema())->hasTable($result));
    }

    #[RequiresPhpExtension('sqlite3')]
    public function testOpenThrowsExceptionWhenNativeConnectionIsNotPdo(): void
    {
        $connection = DriverManager::getConnection([
            'driver' => 'sqlite3',
            'memory' => true,
        ]);
        $entityManager = new EntityManager($connection, self::getEntityManager()->getConfiguration());
        $sessionHandler = new OrmSessionHandler(self::createManagerRegistry($entityManager));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Native connection for manager "some-manager" is not an instance of \PDO.');

        $sessionHandler->open('', 'some-session');
    }

    public function testReadReturnsWrittenData(): void
    {
        $sessionHandler = self::createSessionHandler();
        self::writeSession($sessionHandler, 'some-id', 'some-data');

        $sessionHandler->open('', 'some-session');
        $result = $sessionHandler->read('some-id');
        $sessionHandler->close();

        self::assertSame('some-data', $result);
        self::assertSame(['some-id' => 'some-data'], self::fetchSessions());
    }

    public function testResetMakesSessionHandlerUseNewNativeConnection(): void
    {
        $sessionHandler = self::createSessionHandler();
        self::writeSession($sessionHandler, 'some-id', 'some-data');
        self::getEntityManager()->getConnection()
            ->close();
        self::initDatabase();

        $sessionHandler->reset();
        self::writeSession($sessionHandler, 'some-other-id', 'some-other-data');

        self::assertSame(['some-other-id' => 'some-other-data'], self::fetchSessions());
    }

    public function testUpdateTimestampProlongsSession(): void
    {
        $sessionHandler = self::createSessionHandler();
        self::writeSession($sessionHandler, 'some-id', 'some-data');
        $connection = self::getEntityManager()->getConnection();
        $connection->update('app_sessions', ['app_session_lifetime' => 1], ['app_session_id' => 'some-id']);

        $sessionHandler->open('', 'some-session');
        $result = $sessionHandler->updateTimestamp('some-id', 'some-data');
        $sessionHandler->close();

        self::assertTrue($result);
        self::assertGreaterThan(
            \time(),
            $connection->fetchOne('SELECT app_session_lifetime FROM app_sessions')
        );
    }

    public function testValidateIdChecksThatSessionExists(): void
    {
        $sessionHandler = self::createSessionHandler();
        self::writeSession($sessionHandler, 'some-id', 'some-data');

        $sessionHandler->open('', 'some-session');
        $existingIdResult = $sessionHandler->validateId('some-id');
        $missingIdResult = $sessionHandler->validateId('some-missing-id');
        $sessionHandler->close();

        self::assertTrue($existingIdResult);
        self::assertFalse($missingIdResult);
    }

    public function testWriteUsesPrimaryConnectionAndRestoresReplica(): void
    {
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'keepReplica' => true,
            'primary' => ['memory' => true],
            'replica' => [['memory' => true]],
            'wrapperClass' => PrimaryReadReplicaConnection::class,
        ]);
        self::assertInstanceOf(PrimaryReadReplicaConnection::class, $connection);
        $entityManager = new EntityManager($connection, self::getEntityManager()->getConfiguration());
        $sessionHandler = new OrmSessionHandler(self::createManagerRegistry($entityManager));
        $schema = $sessionHandler->configureSchema(new Schema());
        $isConnectedToPrimaryAfterHandlerCreation = $connection->isConnectedToPrimary();
        $connection->ensureConnectedToPrimary();
        foreach ($schema->toSql($connection->getDatabasePlatform()) as $sql) {
            $connection->executeStatement($sql);
        }
        $connection->ensureConnectedToReplica();

        self::writeSession($sessionHandler, 'some-id', 'some-data');

        self::assertFalse($isConnectedToPrimaryAfterHandlerCreation);
        $connection->ensureConnectedToPrimary();
        self::assertSame('some-id', $connection->fetchOne('SELECT sess_id FROM sessions'));
    }

    private static function createManagerRegistry(ObjectManager $objectManager): ManagerRegistry
    {
        $container = new Container();
        $container->set('some_manager_service', $objectManager);

        return new Registry(
            $container,
            [],
            ['some-manager' => 'some_manager_service'],
            'some-connection',
            'some-manager'
        );
    }

    private static function createSessionHandler(): OrmSessionHandler
    {
        self::bootKernel(['environment' => 'orm_session_handler']);
        self::initDatabase();

        return self::getService(OrmSessionHandler::class);
    }

    /**
     * @return array<string, string>
     */
    private static function fetchSessions(): array
    {
        /** @var array<string, string> $sessions */
        $sessions = self::getEntityManager()->getConnection()
            ->fetchAllKeyValue('SELECT app_session_id, app_session_data FROM app_sessions');

        return $sessions;
    }

    private static function writeSession(OrmSessionHandler $sessionHandler, string $id, string $data): void
    {
        $sessionHandler->open('', 'some-session');
        $sessionHandler->write($id, $data);
        $sessionHandler->close();
    }
}
