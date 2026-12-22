<?php
declare(strict_types=1);

namespace EonX\EasyEventDispatcher\Tests\Stub\Listener;

use EonX\EasyEventDispatcher\Tests\Stub\Event\EventStub;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class EventListenerStub
{
    /**
     * @var array<string, \EonX\EasyEventDispatcher\Tests\Stub\Event\EventStub[]>
     */
    private array $receivedEvents = [];

    /**
     * @return array<string, \EonX\EasyEventDispatcher\Tests\Stub\Event\EventStub[]>
     */
    public function getReceivedEvents(): array
    {
        return $this->receivedEvents;
    }

    #[AsEventListener]
    public function onEventClass(EventStub $event): void
    {
        $this->receivedEvents['class'][] = $event;
    }

    #[AsEventListener(event: 'some-event-name')]
    public function onEventName(EventStub $event): void
    {
        $this->receivedEvents['name'][] = $event;
    }
}
