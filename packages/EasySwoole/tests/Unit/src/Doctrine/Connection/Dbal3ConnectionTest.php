<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Doctrine\Connection;

use Doctrine\DBAL\Driver\Exception;
use Doctrine\DBAL\ParameterType;
use EonX\EasySwoole\Doctrine\Client\PdoClient;
use EonX\EasySwoole\Doctrine\ClientConfig\PdoClientConfig;
use EonX\EasySwoole\Doctrine\Connection\Dbal3Connection;
use EonX\EasySwoole\Doctrine\Connection\DbalConnection;
use EonX\EasySwoole\Doctrine\Factory\PdoClientFactory;
use EonX\EasySwoole\Doctrine\Pool\PdoClientPool;
use EonX\EasySwoole\Tests\Fixture\Runner\CoroutineRunner;
use EonX\EasySwoole\Tests\Unit\AbstractDbal3TestCase;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

final class Dbal3ConnectionTest extends AbstractDbal3TestCase
{
    /**
     * @see testItConvertsConnectionError
     */
    public static function provideMethodsWithConvertedErrors(): iterable
    {
        yield 'lastInsertId' => ['lastInsertId'];

        yield 'prepare' => ['prepare', ['SELECT 1']];

        yield 'query' => ['query', ['SELECT 1']];
    }

    #[RunInSeparateProcess]
    public function testGetNativeConnectionMarksClientAsUsed(): void
    {
        self::loadDbal3();

        $client = CoroutineRunner::run(static function (): PdoClient {
            $pool = self::createPool(self::getConnectionParams());
            $connection = new Dbal3Connection($pool);
            $connection->getNativeConnection();
            unset($connection);

            return $pool->get();
        });

        self::assertNotNull($client->getLastUsedTime());
    }

    #[DataProvider('provideMethodsWithConvertedErrors')]
    #[RunInSeparateProcess]
    public function testItConvertsConnectionError(string $method, array $arguments = []): void
    {
        self::loadDbal3();
        $params = self::getConnectionParams();
        self::stopServer();
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Connection refused');

        CoroutineRunner::run(
            static fn(): mixed => new Dbal3Connection(self::createPool($params))->{$method}(...$arguments)
        );
    }

    #[RunInSeparateProcess]
    public function testItExecutesQueries(): void
    {
        self::loadDbal3();

        $result = CoroutineRunner::run(static function (): array {
            $pool = self::createPool(self::getConnectionParams());
            $connection = new Dbal3Connection($pool);
            $connection->exec('CREATE TABLE some_table (id INTEGER PRIMARY KEY, name TEXT)');
            $isTransactionStarted = $connection->beginTransaction();
            $statement = $connection->prepare('INSERT INTO some_table (name) VALUES (?)');
            $statement->bindValue(1, 'first', ParameterType::STRING);
            $affectedRows = $statement->execute()
                ->rowCount();
            $lastInsertId = $connection->lastInsertId();
            $isCommitted = $connection->commit();
            $connection->beginTransaction();
            $connection->exec('DELETE FROM some_table');
            $isRolledBack = $connection->rollBack();
            $names = $connection->query('SELECT name FROM some_table')
                ->fetchFirstColumn();
            $quoted = $connection->quote('some-value');
            $serverVersion = $connection->getServerVersion();
            /** @var \PDO $nativeConnection */
            $nativeConnection = $connection->getNativeConnection();
            unset($connection, $statement);

            return [
                'affectedRows' => $affectedRows,
                'errorMode' => $nativeConnection->getAttribute(PDO::ATTR_ERRMODE),
                'isClientReturnedToPool' => $pool->get()
                    ->__getObject() === $nativeConnection,
                'isCommitted' => $isCommitted,
                'isRolledBack' => $isRolledBack,
                'isTransactionStarted' => $isTransactionStarted,
                'lastInsertId' => $lastInsertId,
                'names' => $names,
                'quoted' => $quoted,
                'serverVersion' => $serverVersion,
            ];
        });

        self::assertSame([
            'affectedRows' => 1,
            'errorMode' => PDO::ERRMODE_EXCEPTION,
            'isClientReturnedToPool' => true,
            'isCommitted' => true,
            'isRolledBack' => true,
            'isTransactionStarted' => true,
            'lastInsertId' => '1',
            'names' => ['first'],
            'quoted' => "'some-value'",
            'serverVersion' => '8.4.5',
        ], $result);
    }

    #[RunInSeparateProcess]
    public function testItReplacesDbalConnection(): void
    {
        self::loadDbal3();

        $connection = CoroutineRunner::run(
            static fn(): object => new DbalConnection(self::createPool(self::getConnectionParams()))
        );

        self::assertSame(Dbal3Connection::class, $connection::class);
    }

    private static function createPool(array $params): PdoClientPool
    {
        return new PdoClientPool(new PdoClientFactory(), new PdoClientConfig($params), 1, false, 60);
    }
}
