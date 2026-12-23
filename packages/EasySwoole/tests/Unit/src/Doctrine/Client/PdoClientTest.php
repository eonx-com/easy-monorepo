<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Doctrine\Client;

use EonX\EasySwoole\Doctrine\Client\PdoClient;
use EonX\EasySwoole\Doctrine\ClientConfig\PdoClientConfig;
use EonX\EasySwoole\Tests\Unit\AbstractDatabaseServerTestCase;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PDO;
use RuntimeException;

final class PdoClientTest extends AbstractDatabaseServerTestCase
{
    public function testItFailsWithUnsupportedDriver(): void
    {
        $this->expectExceptionObject(new RuntimeException('Driver "pdo_sqlite" not supported'));

        new PdoClient(new PdoClientConfig(['driver' => 'pdo_sqlite']));
    }

    public function testItSetsErrorModeToExceptionAfterCall(): void
    {
        $sut = new PdoClient(new PdoClientConfig(self::getConnectionParams()));
        $startTime = \microtime(true);
        $lastUsedTimeBeforeCall = $sut->getLastUsedTime();

        $result = $sut->query('SELECT 5')
            ->fetchColumn();

        self::assertSame(5, $result);
        /** @var \PDO $pdo */
        $pdo = $sut->__getObject();
        self::assertSame(PDO::ERRMODE_EXCEPTION, $pdo->getAttribute(PDO::ATTR_ERRMODE));
        self::assertNull($lastUsedTimeBeforeCall);
        self::assertGreaterThanOrEqual($startTime, $sut->getLastUsedTime());
    }

    public function testItSucceedsWithoutCredentialsInLog(): void
    {
        $handler = new TestHandler();
        $params = self::getConnectionParams();

        new PdoClient(new PdoClientConfig(params: $params, logger: new Logger('test', [$handler])));

        $records = $handler->getRecords();
        self::assertCount(1, $records);
        self::assertSame(
            [
                'params' => [
                    'dbname' => 'some_database',
                    'driver' => 'pdo_mysql',
                    'host' => '127.0.0.1',
                    'port' => $params['port'],
                ],
            ],
            $records[0]->context
        );
    }
}
