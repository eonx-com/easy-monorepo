<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\EasyEventDispatcher\Stub;

use ArrayObject;
use EonX\EasyTest\EasyEventDispatcher\Dispatcher\EventDispatcherStub;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\EventDispatcher\EventDispatcher;

final class EventDispatcherStubTest extends TestCase
{
    public function testDispatchCallsTheCallbackOfTheEventClassBeforeTheListeners(): void
    {
        $calls = [];
        $event = new stdClass();
        $eventDispatcher = new EventDispatcher();
        $eventDispatcher->addListener('some-event', static function (object $event) use (&$calls): void {
            $calls[] = ['listener', $event];
        });
        $sut = new EventDispatcherStub($eventDispatcher);
        $sut->addDispatchCallback(
            stdClass::class,
            static function (object $event, ?string $eventName) use (&$calls): void {
                $calls[] = ['callback', $event, $eventName];
            }
        );

        $sut->dispatch(new ArrayObject(), 'another-event');
        $sut->dispatch($event, 'some-event');

        self::assertSame([['callback', $event, 'some-event'], ['listener', $event]], $calls);
    }

    public function testDispatchRemembersEventsAndReturnsTheEvent(): void
    {
        $firstEvent = new stdClass();
        $secondEvent = new ArrayObject();
        $sut = new EventDispatcherStub(new EventDispatcher());

        $result = $sut->dispatch($firstEvent);
        $sut->dispatch($secondEvent, 'some-event');

        self::assertSame($firstEvent, $result);
        self::assertSame(
            [
                [
                    'event' => $firstEvent,
                    'eventName' => null,
                ],
                [
                    'event' => $secondEvent,
                    'eventName' => 'some-event',
                ],
            ],
            $sut->getDispatchedEvents()
        );
    }
}
