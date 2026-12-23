<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Laravel;

use Doctrine\DBAL\DriverManager;
use EonX\EasyEventDispatcher\Laravel\EasyEventDispatcherServiceProvider;
use EonX\EasyLock\Laravel\EasyLockServiceProvider;
use EonX\EasyWebhook\Doctrine\Provider\DoctrineDbalStatementProvider;
use EonX\EasyWebhook\Doctrine\Store\DoctrineDbalStore;
use EonX\EasyWebhook\Laravel\EasyWebhookServiceProvider;
use EonX\EasyWebhook\Tests\Unit\AbstractUnitTestCase;
use Illuminate\Bus\BusServiceProvider;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Foundation\Application;
use Illuminate\Queue\Queue;
use Illuminate\Support\Facades\Facade;
use Monolog\Handler\NullHandler;

abstract class AbstractLaravelTestCase extends AbstractUnitTestCase
{
    private ?Application $app = null;

    protected function tearDown(): void
    {
        Queue::createPayloadUsing(null);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);

        parent::tearDown();
    }

    protected function createDoctrineDbalStore(): DoctrineDbalStore
    {
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);

        foreach (new DoctrineDbalStatementProvider($connection)->migrateStatements() as $statement) {
            $connection->executeStatement($statement);
        }

        return new DoctrineDbalStore(self::getRandomGenerator(), $connection, $this->getDataCleaner());
    }

    /**
     * @param string[]|null $providers
     */
    protected function getApplication(?array $providers = null, ?array $config = null): Application
    {
        if ($this->app !== null) {
            return $this->app;
        }

        $this->app = new Application(__DIR__);
        Facade::setFacadeApplication($this->app);
        $this->app->instance('config', new ConfigRepository([
            'logging' => [
                'channels' => [
                    'null' => [
                        'driver' => 'monolog',
                        'handler' => NullHandler::class,
                    ],
                ],
                'default' => 'null',
            ],
        ]));

        if ($config !== null) {
            \config($config);
        }

        $providers = \array_merge($providers ?? [], [
            BusServiceProvider::class,
            EasyEventDispatcherServiceProvider::class,
            EasyLockServiceProvider::class,
            EasyWebhookServiceProvider::class,
        ]);

        foreach ($providers as $provider) {
            $this->app->register($provider);
        }

        $this->app->boot();

        return $this->app;
    }
}
