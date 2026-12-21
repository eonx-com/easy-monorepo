<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Laravel;

use EonX\EasyDoctrine\Laravel\EasyDoctrineServiceProvider;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Foundation\Application;

abstract class AbstractLaravelTestCase extends AbstractUnitTestCase
{
    private ?Application $app = null;

    protected function getApp(): Application
    {
        if ($this->app !== null) {
            return $this->app;
        }

        $this->app = new Application(__DIR__);
        $this->app->instance('config', new ConfigRepository());
        $this->app->register(EasyDoctrineServiceProvider::class);

        return $this->app;
    }
}
