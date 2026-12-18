<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Laravel\Warmers;

use EonX\EasyServerless\Laravel\Warmers\DatabaseConnectionsWarmer;
use EonX\EasyServerless\Tests\Unit\Laravel\AbstractLaravelTestCase;
use Illuminate\Database\Connection;
use RuntimeException;

final class DatabaseConnectionsWarmerTest extends AbstractLaravelTestCase
{
    public function testWarmDisconnectsAllConnectionsAndThrowsWhenRollbackCallbackFails(): void
    {
        // Laravel 13.17 added the direct PDO instance and the rollback callbacks run by disconnect() together
        if (\method_exists(Connection::class, 'setDirectPdo') === false) {
            self::markTestSkipped('Before Laravel 13.17, disconnect() does not run the rollback callbacks');
        }

        $app = $this->getApplication([
            'database' => [
                'connections' => [
                    'failing' => [
                        'database' => ':memory:',
                        'driver' => 'sqlite',
                    ],
                    'next' => [
                        'database' => ':memory:',
                        'driver' => 'sqlite',
                    ],
                ],
                'default' => 'failing',
            ],
        ]);
        /** @var \Illuminate\Database\DatabaseManager $databaseManager */
        $databaseManager = $app->make('db');
        $exception = new RuntimeException('Rollback callback failed.');
        $failingConnection = $databaseManager->connection('failing');
        // Laravel runs the rollback callbacks of the open transactions when it disconnects
        $failingConnection->beginTransaction();
        $failingConnection->afterRollBack(static fn(): never => throw $exception);
        $nextConnection = $databaseManager->connection('next');
        $nextConnection->getPdo();
        $sut = new DatabaseConnectionsWarmer($app);
        $thrownException = null;

        try {
            $sut->warm();
        } catch (RuntimeException $thrownException) {
            // Asserted with the connections, after the warm-up
        }

        self::assertSame($exception, $thrownException);
        self::assertNull($failingConnection->getRawPdo());
        self::assertNull($nextConnection->getRawPdo());
    }

    public function testWarmDisconnectsResolvedConnections(): void
    {
        $app = $this->getApplication([
            'database' => [
                'connections' => [
                    'first' => [
                        'database' => ':memory:',
                        'driver' => 'sqlite',
                    ],
                    'second' => [
                        'database' => ':memory:',
                        'driver' => 'sqlite',
                    ],
                ],
                'default' => 'first',
            ],
        ]);
        /** @var \Illuminate\Database\DatabaseManager $databaseManager */
        $databaseManager = $app->make('db');
        $firstConnection = $databaseManager->connection('first');
        $firstConnection->getPdo();
        $secondConnection = $databaseManager->connection('second');
        $secondConnection->getPdo();
        $sut = new DatabaseConnectionsWarmer($app);

        $sut->warm();

        self::assertNull($firstConnection->getRawPdo());
        self::assertNull($secondConnection->getRawPdo());
    }

    public function testWarmDoesNotResolveDatabaseManager(): void
    {
        $app = $this->getApplication();
        $sut = new DatabaseConnectionsWarmer($app);

        $sut->warm();

        self::assertFalse($app->resolved('db'));
    }
}
