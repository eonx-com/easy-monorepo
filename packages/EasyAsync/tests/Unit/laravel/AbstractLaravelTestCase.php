<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Laravel;

use EonX\EasyAsync\Laravel\EasyAsyncServiceProvider;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Foundation\Application;

abstract class AbstractLaravelTestCase extends AbstractUnitTestCase
{
    private ?Application $app = null;

    protected function getApplication(?array $config = null): Application
    {
        if ($this->app !== null) {
            return $this->app;
        }

        $this->app = new Application(__DIR__);
        $this->app->instance('config', new ConfigRepository());

        if ($config !== null) {
            \config($config);
        }

        $this->app->register(EasyAsyncServiceProvider::class);
        $this->app->boot();

        return $this->app;
    }
}
