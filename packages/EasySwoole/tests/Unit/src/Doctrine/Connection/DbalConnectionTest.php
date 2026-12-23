<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Doctrine\Connection;

use Doctrine\DBAL\Driver\Exception;
use EonX\EasySwoole\Doctrine\Client\PdoClient;
use EonX\EasySwoole\Doctrine\ClientConfig\PdoClientConfig;
use EonX\EasySwoole\Doctrine\Connection\DbalConnection;
use EonX\EasySwoole\Doctrine\Factory\PdoClientFactory;
use EonX\EasySwoole\Doctrine\Pool\PdoClientPool;
use EonX\EasySwoole\Tests\Fixture\Runner\CoroutineRunner;
use EonX\EasySwoole\Tests\Unit\AbstractDatabaseServerTestCase;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;

final class DbalConnectionTest extends AbstractDatabaseServerTestCase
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

    public function testConnectionReturnsClientToPool(): void
    {
        $nativeConnections = CoroutineRunner::run(static function (): array {
            $pool = self::createPool(self::getConnectionParams());
            $firstConnection = new DbalConnection($pool);
            $firstNativeConnection = $firstConnection->getNativeConnection();
            unset($firstConnection);

            return [$firstNativeConnection, new DbalConnection($pool)->getNativeConnection()];
        });

        self::assertSame($nativeConnections[0], $nativeConnections[1]);
    }

    public function testGetNativeConnectionMarksClientAsUsed(): void
    {
        $client = CoroutineRunner::run(static function (): PdoClient {
            $pool = self::createPool(self::getConnectionParams());
            $connection = new DbalConnection($pool);
            $connection->getNativeConnection();
            unset($connection);

            return $pool->get();
        });

        self::assertNotNull($client->getLastUsedTime());
    }

    public function testGetNativeConnectionThrowsExceptionsOnErrors(): void
    {
        $result = CoroutineRunner::run(static fn(): object => self::createConnection()->getNativeConnection());

        self::assertInstanceOf(PDO::class, $result);
        self::assertSame(PDO::ERRMODE_EXCEPTION, $result->getAttribute(PDO::ATTR_ERRMODE));
    }

    #[DataProvider('provideMethodsWithConvertedErrors')]
    public function testItConvertsConnectionError(string $method, array $arguments = []): void
    {
        $params = self::getConnectionParams();
        self::stopServer();
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Connection refused');

        CoroutineRunner::run(
            static fn(): mixed => new DbalConnection(self::createPool($params))->{$method}(...$arguments)
        );
    }

    public function testItExecutesQueries(): void
    {
        $result = CoroutineRunner::run(static function (): array {
            $connection = self::createConnection();
            $connection->exec('CREATE TABLE some_table (id INTEGER PRIMARY KEY, name TEXT)');
            $connection->beginTransaction();
            $affectedRows = $connection->exec("INSERT INTO some_table (name) VALUES ('first'), ('second')");
            $lastInsertId = $connection->lastInsertId();
            $connection->commit();
            $connection->beginTransaction();
            $connection->exec('DELETE FROM some_table');
            $connection->rollBack();

            return [
                'affectedRows' => $affectedRows,
                'lastInsertId' => $lastInsertId,
                'names' => $connection->query('SELECT name FROM some_table ORDER BY id')
                    ->fetchFirstColumn(),
                'quoted' => $connection->quote('some-value'),
                'serverVersion' => $connection->getServerVersion(),
            ];
        });

        self::assertSame([
            'affectedRows' => 2,
            'lastInsertId' => '2',
            'names' => ['first', 'second'],
            'quoted' => "'some-value'",
            'serverVersion' => '8.4.5',
        ], $result);
    }

    private static function createConnection(): DbalConnection
    {
        return new DbalConnection(self::createPool(self::getConnectionParams()));
    }

    private static function createPool(array $params): PdoClientPool
    {
        return new PdoClientPool(new PdoClientFactory(), new PdoClientConfig($params), 1, false, 60);
    }
}
