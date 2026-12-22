<?php
declare(strict_types=1);

namespace EonX\EasyEventDispatcher\Tests\Unit\Laravel;

use EonX\EasyEventDispatcher\Laravel\EasyEventDispatcherServiceProvider;
use EonX\EasyEventDispatcher\Tests\Stub\Event\EventStub;
use EonX\EasyEventDispatcher\Tests\Stub\Listener\EventListenerStub;
use EonX\EasyEventDispatcher\Tests\Unit\AbstractUnitTestCase;
use Illuminate\Contracts\Events\Dispatcher as IlluminateDispatcherContract;
use Illuminate\Foundation\Application;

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

    protected function getApp(): Application
    {
        if ($this->app !== null) {
            return $this->app;
        }

        $this->app = new Application(__DIR__);
        $this->app->register(EasyEventDispatcherServiceProvider::class);
        $this->app->singleton(EventListenerStub::class);

        $eventDispatcher = $this->app->make(IlluminateDispatcherContract::class);
        $eventDispatcher->listen(EventStub::class, [EventListenerStub::class, 'onEventClass']);
        $eventDispatcher->listen('some-event-name', [EventListenerStub::class, 'onEventName']);

        return $this->app;
    }
}
