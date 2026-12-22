<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Unit\Laravel;

use EonX\EasyDecision\Factory\DecisionFactoryInterface;
use EonX\EasyDecision\Laravel\EasyDecisionServiceProvider;
use EonX\EasyDecision\Tests\Unit\AbstractUnitTestCase;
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
        $this->app->instance('config', new ConfigRepository([
            'easy-decision' => $config ?? [],
        ]));
        $this->app->register(EasyDecisionServiceProvider::class);
        $this->app->boot();

        return $this->app;
    }

    protected function getDecisionFactory(): DecisionFactoryInterface
    {
        return $this->getApplication()
            ->make(DecisionFactoryInterface::class);
    }
}
