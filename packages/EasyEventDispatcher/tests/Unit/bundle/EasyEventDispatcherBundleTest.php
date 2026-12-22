<?php
declare(strict_types=1);

namespace EonX\EasyEventDispatcher\Tests\Unit\Bundle;

use EonX\EasyEventDispatcher\Dispatcher\EventDispatcher;
use EonX\EasyEventDispatcher\Tests\Stub\Event\EventStub;
use EonX\EasyEventDispatcher\Tests\Stub\Listener\EventListenerStub;
use EonX\EasyEventDispatcher\Tests\Unit\AbstractUnitTestCase;

final class EasyEventDispatcherBundleTest extends AbstractUnitTestCase
{
    public function testDispatchWithEventNameNotifiesOnlyListenersOfEventName(): void
    {
        $event = new EventStub();
        /** @var \EonX\EasyEventDispatcher\Dispatcher\EventDispatcherInterface $sut */
        $sut = self::getService('test.easy_event_dispatcher');

        $result = $sut->dispatch($event, 'some-event-name');

        self::assertSame($event, $result);
        self::assertSame(
            [
                'name' => [$event],
            ],
            self::getService(EventListenerStub::class)->getReceivedEvents()
        );
    }

    public function testDispatchWithoutEventNameNotifiesOnlyListenersOfEventClass(): void
    {
        $event = new EventStub();
        /** @var \EonX\EasyEventDispatcher\Dispatcher\EventDispatcherInterface $sut */
        $sut = self::getService('test.easy_event_dispatcher');

        $result = $sut->dispatch($event);

        self::assertSame($event, $result);
        self::assertSame(
            [
                'class' => [$event],
            ],
            self::getService(EventListenerStub::class)->getReceivedEvents()
        );
    }

    public function testEventDispatcherInstance(): void
    {
        $result = self::getService('test.easy_event_dispatcher');

        self::assertInstanceOf(EventDispatcher::class, $result);
    }
}
