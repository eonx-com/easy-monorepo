<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Doctrine\Pool;

use EonX\EasySwoole\Doctrine\Client\PdoClient;
use EonX\EasySwoole\Doctrine\ClientConfig\PdoClientConfig;
use EonX\EasySwoole\Doctrine\Factory\PdoClientFactory;
use EonX\EasySwoole\Doctrine\Pool\PdoClientPool;
use EonX\EasySwoole\Tests\Fixture\Runner\CoroutineRunner;
use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasySwoole\Tests\Unit\AbstractDatabaseServerTestCase;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PDOException;

final class PdoClientPoolTest extends AbstractDatabaseServerTestCase
{
    private const string FULL_POOL_SCRIPT = <<<'PHP'
        use EonX\EasySwoole\Doctrine\ClientConfig\PdoClientConfig;
        use EonX\EasySwoole\Doctrine\Factory\PdoClientFactory;
        use EonX\EasySwoole\Doctrine\Pool\PdoClientPool;
        use OpenSwoole\Coroutine;
        use OpenSwoole\Event;

        Coroutine::create(static function (): void {
            $config = new PdoClientConfig(json_decode(getenv('CONNECTION_PARAMS'), true));
            $pool = new PdoClientPool(new PdoClientFactory(), $config, 1, false, 60);
            $client = $pool->get();
            Coroutine::create(static function () use ($client, $pool): void {
                echo ($pool->get() === $client ? 'same client' : 'new client') . PHP_EOL;
            });
            echo 'client is returned' . PHP_EOL;
            $pool->put($client);
        });
        Event::wait();

        $exitWithoutShutdown();
        PHP;

    private const string HEARTBEAT_SCRIPT = <<<'PHP'
        use EonX\EasySwoole\Doctrine\Client\PdoClient;
        use EonX\EasySwoole\Doctrine\ClientConfig\PdoClientConfig;
        use EonX\EasySwoole\Doctrine\Factory\PdoClientFactory;
        use EonX\EasySwoole\Doctrine\Pool\PdoClientPool;
        use OpenSwoole\Coroutine;
        use OpenSwoole\Event;

        Coroutine::create(static function (): void {
            $config = new PdoClientConfig(json_decode(getenv('CONNECTION_PARAMS'), true));
            $createPool = static fn (float $maxIdleTime): PdoClientPool => new PdoClientPool(
                new PdoClientFactory(),
                $config,
                1,
                true,
                $maxIdleTime
            );
            $use = static fn (PdoClient $client) => $client->exec('SET NAMES utf8mb4');
            $kill = static function (PdoClient $client): void {
                try {
                    $client->exec('KILL CONNECTION_ID()');
                } catch (PDOException) {
                }
            };
            $pools = [
                'broken' => [$createPool(60), $kill],
                'empty in round 1' => [$createPool(1), $use],
                'idle' => [$createPool(1), $use],
                'unused' => [$createPool(1), static function (): void {}],
                'used' => [$createPool(60), $use],
            ];

            foreach ([1 => 3_500_000, 2 => 3_000_000] as $round => $delay) {
                $clients = [];

                foreach ($pools as $name => [$pool, $prepareClient]) {
                    if ($round === 1 && $name === 'empty in round 1') {
                        continue;
                    }

                    $clients[$name] = $pool->get();
                    $prepareClient($clients[$name]);
                    $pool->put($clients[$name]);
                }

                Coroutine::usleep($delay);

                foreach ($clients as $name => $client) {
                    $currentClient = $pools[$name][0]->get();
                    $pools[$name][0]->put($currentClient);
                    echo $round . ' ' . $name . ': ' . ($currentClient === $client ? 'same' : 'new') . PHP_EOL;
                }
            }

            Event::exit();
        });
        Event::wait();

        $exitWithoutShutdown();
        PHP;

    public function testGetCreatesClientsUpToPoolSize(): void
    {
        $clients = CoroutineRunner::run(static function (): array {
            $sut = self::createPool(size: 2);
            $firstClient = $sut->get();
            $secondClient = $sut->get();
            $sut->put($firstClient);

            return [$firstClient, $secondClient, $sut->get()];
        });

        self::assertNotSame($clients[0], $clients[1]);
        self::assertSame($clients[0], $clients[2]);
    }

    public function testGetWaitsForClientWhenPoolIsFull(): void
    {
        $output = ScriptRunner::run(self::FULL_POOL_SCRIPT, [
            'CONNECTION_PARAMS' => \json_encode(self::getConnectionParams(), \JSON_THROW_ON_ERROR),
        ]);

        self::assertSame("client is returned\nsame client\n", $output);
    }

    public function testHeartbeatRecyclesClients(): void
    {
        $output = ScriptRunner::run(self::HEARTBEAT_SCRIPT, [
            'CONNECTION_PARAMS' => \json_encode(self::getConnectionParams(), \JSON_THROW_ON_ERROR),
        ]);

        self::assertSame([
            '1 broken: new',
            '1 idle: new',
            '1 unused: same',
            '1 used: same',
            '2 broken: new',
            '2 empty in round 1: new',
            '2 idle: new',
            '2 unused: new',
            '2 used: same',
        ], \explode(\PHP_EOL, \trim($output)));
    }

    public function testPutDiscardsClientWhenRollbackFails(): void
    {
        $handler = new TestHandler();

        $clients = CoroutineRunner::run(static function () use ($handler): array {
            $sut = self::createPool(1, $handler);
            $client = $sut->get();
            $client->beginTransaction();
            self::killConnection($client);
            $sut->put($client);

            return [$client, $sut->get()];
        });

        self::assertNotSame($clients[0], $clients[1]);
        self::assertTrue($handler->hasWarning(
            'Discarding a PDO client that could not be rolled back before returning to the pool'
        ));
    }

    public function testPutRollsBackOpenTransaction(): void
    {
        $handler = new TestHandler();

        $result = CoroutineRunner::run(static function () use ($handler): array {
            $sut = self::createPool(1, $handler);
            $client = $sut->get();
            $client->exec('CREATE TABLE some_table (id INTEGER)');
            $client->beginTransaction();
            $client->exec('INSERT INTO some_table VALUES (1)');
            $sut->put($client);
            $sameClient = $sut->get();

            return [
                'inTransaction' => $sameClient->inTransaction(),
                'isSameClient' => $sameClient === $client,
                'rowCount' => $sameClient->query('SELECT COUNT(*) FROM some_table')
                    ->fetchColumn(),
            ];
        });

        self::assertEquals([
            'inTransaction' => false,
            'isSameClient' => true,
            'rowCount' => 0,
        ], $result);
        self::assertTrue($handler->hasWarning(
            'PDO client returned to the pool with an open transaction; rolling it back'
        ));
    }

    private static function createPool(int $size, ?TestHandler $handler = null): PdoClientPool
    {
        return new PdoClientPool(
            new PdoClientFactory(),
            new PdoClientConfig(
                self::getConnectionParams(),
                logger: $handler === null ? null : new Logger('test', [$handler])
            ),
            $size,
            false,
            60
        );
    }

    private static function killConnection(PdoClient $client): void
    {
        try {
            $client->exec('KILL CONNECTION_ID()');
            self::fail('The connection must be lost.');
        } catch (PDOException) {
        }
    }
}
