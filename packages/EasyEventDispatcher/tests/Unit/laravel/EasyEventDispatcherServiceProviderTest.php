<?php
declare(strict_types=1);

namespace EonX\EasyEventDispatcher\Tests\Unit\Laravel;

use EonX\EasyEventDispatcher\Dispatcher\EventDispatcherInterface;
use EonX\EasyEventDispatcher\Laravel\Dispatchers\EventDispatcher;
use EonX\EasyEventDispatcher\Tests\Stub\Event\EventStub;
use EonX\EasyEventDispatcher\Tests\Stub\Listener\EventListenerStub;

final class EasyEventDispatcherServiceProviderTest extends AbstractLaravelTestCase
{
    public function testDispatchWithEventNameNotifiesOnlyListenersOfEventName(): void
    {
        $app = $this->getApp();
        $event = new EventStub();
        $sut = $app->make(EventDispatcherInterface::class);

        $result = $sut->dispatch($event, 'some-event-name');

        self::assertSame($event, $result);
        self::assertSame(
            [
                'name' => [$event],
            ],
            $app->make(EventListenerStub::class)
                ->getReceivedEvents()
        );
    }

    public function testDispatchWithoutEventNameNotifiesOnlyListenersOfEventClass(): void
    {
        $app = $this->getApp();
        $event = new EventStub();
        $sut = $app->make(EventDispatcherInterface::class);

        $result = $sut->dispatch($event);

        self::assertSame($event, $result);
        self::assertSame(
            [
                'class' => [$event],
            ],
            $app->make(EventListenerStub::class)
                ->getReceivedEvents()
        );
    }

    public function testEventDispatcherInstance(): void
    {
        $app = $this->getApp();

        $result = $app->make(EventDispatcherInterface::class);

        self::assertInstanceOf(EventDispatcher::class, $result);
    }

    public function testEventDispatcherIsSharedInstance(): void
    {
        $app = $this->getApp();

        $result = $app->make(EventDispatcherInterface::class);

        self::assertSame($result, $app->make(EventDispatcherInterface::class));
    }
}
