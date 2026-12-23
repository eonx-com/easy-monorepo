<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit;

use EonX\EasySwoole\Tests\Fixture\Server\MySqlServer;

abstract class AbstractDatabaseServerTestCase extends AbstractUnitTestCase
{
    private static ?MySqlServer $server = null;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['openswoole', 'pdo_mysql'] as $extension) {
            if (\extension_loaded($extension) === false) {
                self::markTestSkipped(\sprintf('PHP extension %s is required.', $extension));
            }
        }

        self::$server = MySqlServer::start();
    }

    protected function tearDown(): void
    {
        self::$server?->stop();
        self::$server = null;

        parent::tearDown();
    }

    protected static function getConnectionParams(): array
    {
        return [
            'dbname' => 'some_database',
            'driver' => 'pdo_mysql',
            'host' => '127.0.0.1',
            'password' => 'some-password',
            'port' => self::$server?->getPort(),
            'user' => 'some-user',
        ];
    }

    protected static function stopServer(): void
    {
        self::$server?->stop();
    }
}
