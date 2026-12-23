<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Laravel;

use EonX\EasyLock\Laravel\EasyLockServiceProvider;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Foundation\Application;
use Monolog\Handler\NullHandler;

abstract class AbstractLaravelTestCase extends AbstractUnitTestCase
{
    private ?Application $app = null;

    protected function tearDown(): void
    {
        $this->app?->flush();
        $this->app = null;

        Application::setInstance();

        parent::tearDown();
    }

    /**
     * @param class-string<\Illuminate\Support\ServiceProvider>[]|null $providers
     */
    protected function getApp(?array $providers = null): Application
    {
        if ($this->app !== null) {
            return $this->app;
        }

        $this->app = new Application(__DIR__);
        $this->app->instance('config', new ConfigRepository([
            'easy-logging' => [
                'stream_handler' => false,
            ],
            'logging' => [
                'default' => 'null',
                'channels' => [
                    'null' => [
                        'driver' => 'monolog',
                        'handler' => NullHandler::class,
                    ],
                ],
            ],
        ]));

        foreach ($providers ?? [] as $provider) {
            $this->app->register($provider);
        }

        $this->app->register(EasyLockServiceProvider::class);

        return $this->app;
    }
}
