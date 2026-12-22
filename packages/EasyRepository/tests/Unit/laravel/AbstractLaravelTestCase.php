<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Unit\Laravel;

use EonX\EasyRepository\Laravel\EasyRepositoryServiceProvider;
use EonX\EasyRepository\Tests\Unit\AbstractUnitTestCase;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;

abstract class AbstractLaravelTestCase extends AbstractUnitTestCase
{
    private ?Application $app = null;

    protected function tearDown(): void
    {
        $this->app?->flush();
        $this->app = null;

        Application::setInstance();
        Model::unsetConnectionResolver();
        Model::unsetEventDispatcher();

        parent::tearDown();
    }

    protected function assertInstanceInApp(string $concrete, string $abstract): void
    {
        self::assertInstanceOf($concrete, $this->getApplication()->get($abstract));
    }

    /**
     * @param array<class-string, class-string> $repositories
     */
    protected function getApplication(array $repositories = []): Application
    {
        if ($this->app !== null) {
            return $this->app;
        }

        $this->app = new Application(__DIR__);
        $this->app->instance('config', new ConfigRepository([
            'database' => [
                'connections' => [
                    'sqlite' => [
                        'database' => ':memory:',
                        'driver' => 'sqlite',
                    ],
                ],
                'default' => 'sqlite',
            ],
            'easy-repository' => $repositories === [] ? [] : [
                'repositories' => $repositories,
            ],
        ]));
        $this->app->register(DatabaseServiceProvider::class);
        $this->app->register(EasyRepositoryServiceProvider::class);
        $this->app->boot();

        return $this->app;
    }
}
