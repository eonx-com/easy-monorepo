<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Laravel\Warmers;

use EonX\EasyServerless\Laravel\Warmers\DatabaseConnectionsWarmer;
use EonX\EasyServerless\Tests\Unit\Laravel\AbstractLaravelTestCase;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;
use RuntimeException;

final class DatabaseConnectionsWarmerTest extends AbstractLaravelTestCase
{
    public function testWarmDisconnectsNextConnectionsAndThrowsWhenDisconnectFails(): void
    {
        $databaseManager = $this->createMock(DatabaseManager::class);
        $databaseManager
            ->method('getConnections')
            ->willReturn([
                'failing' => $this->createStub(ConnectionInterface::class),
                'next' => $this->createStub(ConnectionInterface::class),
            ]);
        // Laravel runs the rollback callbacks of the open transactions when it disconnects, and they can throw
        $databaseManager
            ->expects(self::exactly(2))
            ->method('disconnect')
            ->willReturnCallback(static function (string $name): void {
                if ($name === 'failing') {
                    throw new RuntimeException('__disconnect_error__');
                }
            });
        $app = $this->getApplication();
        $app->instance('db', $databaseManager);
        $sut = new DatabaseConnectionsWarmer($app);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('__disconnect_error__');

        $sut->warm();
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
