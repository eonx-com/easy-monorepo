<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application;

use EonX\EasySwoole\Tests\Fixture\Server\MySqlServer;

abstract class AbstractDatabaseServerTestCase extends AbstractApplicationTestCase
{
    protected ?MySqlServer $databaseServer = null;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['openswoole', 'pdo_mysql'] as $extension) {
            if (\extension_loaded($extension) === false) {
                self::markTestSkipped(\sprintf('PHP extension %s is required.', $extension));
            }
        }

        $this->databaseServer = MySqlServer::start();
        $_SERVER['EASY_SWOOLE_TEST_DATABASE_PORT'] = (string) $this->databaseServer->getPort();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->databaseServer?->stop();
    }
}
