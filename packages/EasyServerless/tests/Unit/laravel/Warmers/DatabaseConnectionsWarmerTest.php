<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Laravel\Warmers;

use EonX\EasyServerless\Laravel\Warmers\DatabaseConnectionsWarmer;
use EonX\EasyServerless\Tests\Unit\Laravel\AbstractLaravelTestCase;

final class DatabaseConnectionsWarmerTest extends AbstractLaravelTestCase
{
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
