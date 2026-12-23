<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Common\Trait;

use ArrayObject;
use Carbon\Carbon;
use EonX\EasyTest\Common\Clock\CarbonClock;
use EonX\EasyTest\Common\Trait\MessengerAssertionsTrait;
use EonX\EasyTest\Tests\Fixture\Autoloader\ClassHidingAutoloader;
use EonX\EasyTest\Tests\Fixture\Message\DummyMessage;
use EonX\EasyTest\Tests\Fixture\Message\FailingDummyMessage;
use LogicException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use ReflectionClass;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\EventListener\AddErrorDetailsStampListener;
use Symfony\Component\Messenger\EventListener\SendFailedMessageForRetryListener;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;
use Symfony\Component\Messenger\Middleware\SendMessageMiddleware;
use Symfony\Component\Messenger\Retry\MultiplierRetryStrategy;
use Symfony\Component\Messenger\RoutableMessageBus;
use Symfony\Component\Messenger\Stamp\DelayStamp;
use Symfony\Component\Messenger\Stamp\ErrorDetailsStamp;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Messenger\Transport\Sender\SendersLocator;

final class MessengerAssertionsTraitTest extends KernelTestCase
{
    use ClockSensitiveTrait;
    use MessengerAssertionsTrait;

    private static ?Container $containerStub = null;

    protected function tearDown(): void
    {
        self::$containerStub = null;
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @see testConsumeAsyncMessagesFails
     */
    public static function provideNotMatchingExpectations(): iterable
    {
        yield 'Fewer failures in the exact list' => [
            'expectations' => [
                'expectedFailures' => [
                    [RuntimeException::class => 77],
                ],
            ],
            'expectedMessage' => 'The thrown exceptions do not match the expected list exactly.',
        ];

        yield 'Other delays' => [
            'expectations' => [
                'expectedFailures' => [
                    RuntimeException::class => 77,
                ],
                'expectedDelays' => [1],
            ],
            'expectedMessage' => 'Consuming was expected to move the clock by [1] second(s),'
                . ' but it moved by [1, 2, 4].',
        ];

        yield 'Invalid failures' => [
            'expectations' => [
                'expectedFailures' => [42],
            ],
            'expectedMessage' => 'In a list of expected failures every entry must be an exception class',
        ];

        yield 'Invalid delays' => [
            'expectations' => [
                'expectedFailures' => [
                    RuntimeException::class => 77,
                ],
                'expectedDelays' => [
                    'first' => 1,
                ],
            ],
            'expectedMessage' => 'Expected delays must be a list of seconds',
        ];
    }

    /**
     * @see testAssertMessageSentToAsyncTransportFails
     */
    public static function provideNotSentMessages(): iterable
    {
        yield 'Another class' => [
            'messageClass' => FailingDummyMessage::class,
            'expectedProperties' => [],
            'messagesCount' => 1,
            'expectedMessage' => 'Failed asserting that actual size 0 matches expected size 1.',
        ];

        yield 'Another property value' => [
            'messageClass' => DummyMessage::class,
            'expectedProperties' => [
                'name' => 'another-name',
            ],
            'messagesCount' => 1,
            'expectedMessage' => 'Failed asserting that actual size 0 matches expected size 1.',
        ];

        yield 'Another value of the second property' => [
            'messageClass' => DummyMessage::class,
            'expectedProperties' => [
                'name' => 'some-name',
                'group' => 'another-group',
            ],
            'messagesCount' => 1,
            'expectedMessage' => 'Failed asserting that actual size 0 matches expected size 1.',
        ];

        yield 'Another count' => [
            'messageClass' => DummyMessage::class,
            'expectedProperties' => [
                'name' => 'some-name',
            ],
            'messagesCount' => 2,
            'expectedMessage' => 'Failed asserting that actual size 1 matches expected size 2.',
        ];
    }

    public function testAssertCountOfMessagesSentToTransportFails(): void
    {
        [$messageBus] = $this->arrangeTwoTransportMessenger(new MockClock());
        $messageBus->dispatch(new DummyMessage());

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Failed asserting that actual size 1 matches expected size 2.');

        self::assertCountOfMessagesSentToAsyncTransport(2, DummyMessage::class);
    }

    /**
     * @param class-string $messageClass
     */
    #[DataProvider('provideNotSentMessages')]
    public function testAssertMessageSentToAsyncTransportFails(
        string $messageClass,
        array $expectedProperties,
        int $messagesCount,
        string $expectedMessage,
    ): void {
        [$messageBus] = $this->arrangeTwoTransportMessenger(new MockClock());
        $messageBus->dispatch(new DummyMessage('some-name'));

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage($expectedMessage);

        self::assertMessageSentToAsyncTransport($messageClass, $expectedProperties, $messagesCount);
    }

    public function testAssertMessageSentToAsyncTransportSucceeds(): void
    {
        [$messageBus] = $this->arrangeTwoTransportMessenger(new MockClock());
        $messageBus->dispatch(new DummyMessage('some-name'));
        $messageBus->dispatch(new DummyMessage('another-name'));
        $messageBus->dispatch(new DummyMessage('another-name'));

        self::assertMessageSentToAsyncTransport(DummyMessage::class, ['name' => 'some-name']);
        self::assertMessageSentToAsyncTransport(DummyMessage::class, ['name' => 'another-name'], 2);
        self::assertMessageSentToAsyncTransport(DummyMessage::class, messagesCount: 3);
        self::assertMessageSentToAsyncTransport(FailingDummyMessage::class, messagesCount: 0);
    }

    #[DataProvider('provideNotMatchingExpectations')]
    public function testConsumeAsyncMessagesFails(array $expectations, string $expectedMessage): void
    {
        [$messageBus] = $this->arrangeTwoTransportMessenger(self::mockTime('2035-01-01 00:00:00'));
        $messageBus->dispatch(new DummyMessage());

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage($expectedMessage);

        self::consumeAsyncMessages(...$expectations, transportNames: ['async', 'email_delivery']);
    }

    public function testItAcceptsAnyCodeForNullInTheExactList(): void
    {
        $expectedFailures = [
            [RuntimeException::class => 42],
            [RuntimeException::class => null],
        ];
        $actualFailures = [
            new ErrorDetailsStamp(RuntimeException::class, 999, 'Any code goes'),
            new ErrorDetailsStamp(RuntimeException::class, 42, 'Exact code'),
        ];

        $this->expectNotToPerformAssertions();

        self::assertMessageFailuresExactly($expectedFailures, $actualFailures);
    }

    public function testItComparesClockAdvancesAtMillisecondPrecision(): void
    {
        self::assertClockAdvances([1, 30.5], [1.0000004, 30.499999]);
    }

    public function testItConsumesDelayedRetriesOnTheCarbonClock(): void
    {
        Carbon::setTestNow('2035-01-01 00:00:00');
        $clock = new CarbonClock();
        Clock::set($clock);
        // Built on the container "clock" service, which follows the global clock
        [$messageBus, , $failingHandledAtLog] = $this->arrangeTwoTransportMessenger(new Clock());
        $messageBus->dispatch(new DummyMessage());

        self::consumeAsyncMessages(
            [RuntimeException::class => 77],
            expectedDelays: [1, 2, 4],
            transportNames: ['async', 'email_delivery'],
        );

        self::assertSame(
            ['2035-01-01 00:00:00', '2035-01-01 00:00:01', '2035-01-01 00:00:03', '2035-01-01 00:00:07'],
            \iterator_to_array($failingHandledAtLog)
        );
        self::assertSame('2035-01-01 00:00:07', $clock->now()->format('Y-m-d H:i:s'));
        self::assertSame('2035-01-01 00:00:07', Carbon::now()->format('Y-m-d H:i:s'));
    }

    #[RunInSeparateProcess]
    public function testItConsumesMessagesWithoutTheScopedEventDispatcher(): void
    {
        ClassHidingAutoloader::hide(
            new ReflectionClass(EventDispatcher::class)->getNamespaceName() . '\ScopedEventDispatcher'
        );
        $clock = self::mockTime('2035-01-01 00:00:00');
        [$messageBus] = $this->arrangeTwoTransportMessenger($clock);
        $messageBus->dispatch(new DummyMessage());
        /** @var \Symfony\Component\EventDispatcher\EventDispatcherInterface $eventDispatcher */
        $eventDispatcher = self::getContainer()->get(EventDispatcherInterface::class);
        $listeners = $eventDispatcher->getListeners();

        self::consumeAsyncMessages(
            [RuntimeException::class => 77],
            transportNames: ['async', 'email_delivery'],
        );

        self::assertCount(4, self::getMessagesSentToTransport('email_delivery'));
        self::assertSame($listeners, $eventDispatcher->getListeners());
    }

    public function testItConsumesWithExactFailuresDelaysAndTransportsTogether(): void
    {
        $clock = self::mockTime('2035-01-01 00:00:00');
        [$messageBus, $handledLog] = $this->arrangeTwoTransportMessenger($clock);
        $messageBus->dispatch(new DummyMessage());

        self::consumeAsyncMessages(
            [
                [RuntimeException::class => 77],
                [RuntimeException::class => 77],
                [RuntimeException::class => 77],
                [RuntimeException::class => 77],
            ],
            expectedDelays: [1, 2, 4],
            transportNames: ['async', 'email_delivery'],
        );

        $handledCounts = \array_count_values(\iterator_to_array($handledLog));
        self::assertSame(1, $handledCounts[DummyMessage::class]);
        self::assertSame(4, $handledCounts[FailingDummyMessage::class]);
        self::assertSame('2035-01-01 00:00:07', $clock->now()->format('Y-m-d H:i:s'));
        self::assertCount(4, self::getMessagesSentToTransport('email_delivery', FailingDummyMessage::class));
        self::assertCountOfMessagesSentToAsyncTransport(1);
    }

    public function testItCountsAvailableMessagesAcrossAllTransports(): void
    {
        $asyncTransport = new InMemoryTransport();
        $asyncTransport->send(new Envelope(new DummyMessage('first')));
        $asyncTransport->send(new Envelope(new DummyMessage('second')));
        $emailTransport = new InMemoryTransport();
        $emailTransport->send(new Envelope(new DummyMessage('third')));

        $count = self::countAvailableMessages(['async' => $asyncTransport, 'email_delivery' => $emailTransport]);

        self::assertSame(3, $count);
    }

    public function testItCountsEveryAvailableMessageNotJustTheFirst(): void
    {
        $transport = new InMemoryTransport();
        $transport->send(new Envelope(new DummyMessage('first')));
        $transport->send(new Envelope(new DummyMessage('second')));
        $transport->send(new Envelope(new DummyMessage('third')));

        $count = self::countAvailableMessages(['async' => $transport]);

        self::assertSame(3, $count);
    }

    public function testItDoesNotCountMessagesWaitingOnADelay(): void
    {
        $clock = new MockClock();
        $transport = new InMemoryTransport(null, $clock);
        $transport->send(new Envelope(new DummyMessage(), [new DelayStamp(10_000)]));

        $count = self::countAvailableMessages(['async' => $transport]);

        self::assertSame(0, $count);
        self::assertCount(1, self::getUnhandledEnvelopes($transport));
    }

    public function testItFailsWhenABareClassIsThrownWithACode(): void
    {
        $clock = self::mockTime('2035-01-01 00:00:00');
        [$messageBus] = $this->arrangeTwoTransportMessenger($clock);
        $messageBus->dispatch(new FailingDummyMessage());

        try {
            self::consumeAsyncMessages([RuntimeException::class], transportNames: ['email_delivery']);
        } catch (AssertionFailedError $exception) {
        }

        self::assertStringStartsWith(
            'Exception thrown while handling a message carries an unexpected code, 0 expected.',
            isset($exception) ? $exception->getMessage() : ''
        );
    }

    public function testItFailsWhenAHandlerKeepsDispatchingMessages(): void
    {
        [$messageBus] = $this->arrangeTwoTransportMessenger(new MockClock());
        $messageBus->dispatch(new DummyMessage());
        $handlersLocator = new HandlersLocator([
            DummyMessage::class => [static fn(): Envelope => $messageBus->dispatch(new DummyMessage())],
        ]);
        self::$containerStub?->set(
            'messenger.routable_message_bus',
            new RoutableMessageBus(
                new Container(),
                new MessageBus([new HandleMessageMiddleware($handlersLocator)])
            )
        );

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'Unable to consume all messages from the "async" transport within 100 worker runs.'
        );

        self::consumeAsyncMessages();
    }

    public function testItFailsWhenATransportIsNotInMemory(): void
    {
        $this->arrangeTwoTransportMessenger(new MockClock());
        self::$containerStub?->set('messenger.transport.sync', new ArrayObject());

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'The "sync" transport must use an in-memory DSN in the test environment, got ArrayObject.'
        );

        self::consumeAsyncMessages(transportNames: ['sync']);
    }

    public function testItFailsWhenATransportIsResetWhileConsuming(): void
    {
        [$messageBus] = $this->arrangeTwoTransportMessenger(self::mockTime());
        /** @var \Symfony\Component\EventDispatcher\EventDispatcher $eventDispatcher */
        $eventDispatcher = self::getContainer()->get(EventDispatcherInterface::class);
        /** @var \Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport $asyncTransport */
        $asyncTransport = self::getContainer()->get('messenger.transport.async');
        $eventDispatcher->addListener(WorkerRunningEvent::class, static function () use ($asyncTransport): void {
            $asyncTransport->reset();
        });
        $messageBus->dispatch(new DummyMessage());

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('The "async" in-memory transport was reset while consuming messages');

        self::consumeAsyncMessages(transportNames: ['async', 'email_delivery']);
    }

    public function testItFailsWhenATransportThatStartedEmptyIsResetWhileConsuming(): void
    {
        [$messageBus] = $this->arrangeTwoTransportMessenger(self::mockTime());
        /** @var \Symfony\Component\EventDispatcher\EventDispatcher $eventDispatcher */
        $eventDispatcher = self::getContainer()->get(EventDispatcherInterface::class);
        /** @var \Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport $emailTransport */
        $emailTransport = self::getContainer()->get('messenger.transport.email_delivery');
        $eventDispatcher->addListener(WorkerRunningEvent::class, static function () use ($emailTransport): void {
            $emailTransport->reset();
        });
        $messageBus->dispatch(new DummyMessage());

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('The "email_delivery" in-memory transport was reset while consuming messages');

        self::consumeAsyncMessages(transportNames: ['async', 'email_delivery']);
    }

    public function testItFailsWhenBareClassesAndPairsAreMixedInOneList(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('either all bare exception classes');

        self::assertExpectedFailuresShape([RuntimeException::class, [LogicException::class => 42]]);
    }

    public function testItFailsWhenClockAdvancesDoNotMatchExpectedDelays(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'expected to move the clock by [10, 1, 30, 60] second(s), but it moved by [1, 30, 60]'
        );

        self::assertClockAdvances([10, 1, 30, 60], [1.0, 30.0, 60.0]);
    }

    public function testItFailsWhenExactListEntryIsNotAClassOrAnArray(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('int given at index 1.');

        self::assertExpectedFailuresShape([[RuntimeException::class => 0], 42]);
    }

    public function testItFailsWhenExactListEntryIsNotASinglePairMap(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('an array of 2 entries given at index 0');

        self::assertExpectedFailuresShape([[RuntimeException::class => 42, LogicException::class => 7]]);
    }

    public function testItFailsWhenExactListHasFewerFailuresThanThrown(): void
    {
        $expectedFailures = [
            [RuntimeException::class => 42],
        ];
        $actualFailures = [
            new ErrorDetailsStamp(RuntimeException::class, 42, 'Attempt 1'),
            new ErrorDetailsStamp(RuntimeException::class, 42, 'Attempt 2'),
        ];

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Thrown but not expected');

        self::assertMessageFailuresExactly($expectedFailures, $actualFailures);
    }

    public function testItFailsWhenExactListHasMoreFailuresThanThrown(): void
    {
        $expectedFailures = [
            [RuntimeException::class => 42],
            [RuntimeException::class => 42],
        ];
        $actualFailures = [new ErrorDetailsStamp(RuntimeException::class, 42, 'Attempt 1')];

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage("Expected but never thrown:\n - RuntimeException (code: 42)");

        self::assertMessageFailuresExactly($expectedFailures, $actualFailures);
    }

    public function testItFailsWhenExactListHasNoneOfTheThrownFailures(): void
    {
        $actualFailures = [
            new ErrorDetailsStamp(RuntimeException::class, 42, 'First message'),
            new ErrorDetailsStamp(LogicException::class, 43, 'Second message'),
        ];

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessageMatches(
            '/RuntimeException \(code: 42\): First message.+LogicException \(code: 43\): Second message/s'
        );

        self::assertMessageFailuresExactly([], $actualFailures);
    }

    public function testItFailsWhenExpectedCodeHasAnInvalidTypeInTheExactList(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'An expected exception code must be an integer, a string, or null to accept any code, array given'
            . ' for RuntimeException.'
        );

        self::assertExpectedFailuresShape([[RuntimeException::class => ['not', 'a', 'code']]]);
    }

    public function testItFailsWhenExpectedCodeHasAnInvalidTypeInTheMap(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'An expected exception code must be an integer, a string, or null to accept any code, float given'
            . ' for RuntimeException.'
        );

        self::assertExpectedFailuresShape([RuntimeException::class => 1.5]);
    }

    public function testItFailsWhenExpectedDelaysAreNegative(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('non-negative numbers of seconds, -1 given');

        self::assertExpectedDelaysShape([10, -1]);
    }

    public function testItFailsWhenExpectedDelaysAreNotAList(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('must be a list of seconds');

        self::assertExpectedDelaysShape(['first' => 10]);
    }

    public function testItFailsWhenExpectedDelaysAreNotFinite(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('non-negative numbers of seconds');

        self::assertExpectedDelaysShape([10, \NAN]);
    }

    public function testItFailsWhenExpectedExceptionCarriesAnotherCode(): void
    {
        $expectedFailures = [
            RuntimeException::class => 42,
        ];
        $actualFailures = [new ErrorDetailsStamp(RuntimeException::class, 13, 'Something went wrong')];

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('carries an unexpected code, 42 expected');

        self::assertMessageFailures($expectedFailures, $actualFailures);
    }

    public function testItFailsWhenExpectedExceptionWasNeverThrown(): void
    {
        $expectedFailures = [
            RuntimeException::class => null,
        ];

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage("The following exceptions were expected but never thrown:\n - RuntimeException");

        self::assertMessageFailures($expectedFailures, []);
    }

    public function testItFailsWhenExpectedExceptionsWereNeverThrown(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The following exceptions were expected but never thrown:\n"
            . " - RuntimeException (code: 42)\n - LogicException (any code)\n"
        );

        self::assertMessageFailures([RuntimeException::class => 42, LogicException::class => null], []);
    }

    public function testItFailsWhenMapAndListShapesAreMixed(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Mixing the two shapes is not supported');

        self::assertExpectedFailuresShape([LogicException::class => 42, RuntimeException::class]);
    }

    public function testItFailsWhenNoTransportNamesAreGiven(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('At least one transport name is required');

        self::consumeAsyncMessages(transportNames: []);
    }

    public function testItFailsWhenTheFailedTransportIsListed(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('The "failed" transport must not be consumed');

        self::consumeAsyncMessages(transportNames: ['async', 'failed']);
    }

    public function testItFailsWhenTransportRunsOnAnotherClockThanTheTest(): void
    {
        $transportClock = new MockClock();
        $transport = new InMemoryTransport(null, $transportClock);
        $transport->send(new Envelope(new DummyMessage(), [new DelayStamp(10_000)]));

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('no message became available');

        self::advanceClockToNextDelayedMessage(['async' => $transport], new MockClock('2020-01-01 00:00:00'));
    }

    public function testItFailsWhenTwoTransportNamesResolveToTheSameInstance(): void
    {
        $this->arrangeTwoTransportMessenger(new MockClock());
        self::$containerStub?->set(
            'messenger.transport.async_alias',
            self::$containerStub->get('messenger.transport.async')
        );

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('resolves to the same transport instance');

        self::consumeAsyncMessages(transportNames: ['async', 'async_alias']);
    }

    public function testItFailsWhenUnexpectedExceptionWasThrown(): void
    {
        $actualFailures = [new ErrorDetailsStamp(RuntimeException::class, 0, 'Something went wrong')];

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('RuntimeException (code: 0): Something went wrong');

        self::assertMessageFailures([], $actualFailures);
    }

    public function testItFailsWhenUnexpectedExceptionWasThrownAlongsideExpectedOne(): void
    {
        $expectedFailures = [
            RuntimeException::class => null,
        ];
        $actualFailures = [
            new ErrorDetailsStamp(RuntimeException::class, 0, 'Expected'),
            new ErrorDetailsStamp(LogicException::class, 0, 'Unexpected'),
        ];

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('LogicException (code: 0): Unexpected');

        self::assertMessageFailures($expectedFailures, $actualFailures);
    }

    public function testItMakesADelayedMessageAvailableByMovingTheCarbonClock(): void
    {
        Carbon::setTestNow('2035-01-01 00:00:00');
        $clock = new CarbonClock();
        $transport = new InMemoryTransport(null, $clock);
        $transport->send(new Envelope(new DummyMessage(), [new DelayStamp(10_000)]));

        $advanced = self::advanceClockToNextDelayedMessage(['async' => $transport], $clock);

        self::assertEqualsWithDelta(10.0, $advanced, 0.001);
        self::assertSame(1, self::countAvailableMessages(['async' => $transport]));
        self::assertSame('2035-01-01 00:00:10', Carbon::now()->format('Y-m-d H:i:s'));
    }

    public function testItMakesADelayedMessageAvailableByMovingTheClock(): void
    {
        $clock = new MockClock();
        $transport = new InMemoryTransport(null, $clock);
        $transport->send(new Envelope(new DummyMessage(), [new DelayStamp(10_000)]));

        $advanced = self::advanceClockToNextDelayedMessage(['async' => $transport], $clock);

        self::assertEqualsWithDelta(10.0, $advanced, 0.001);
        self::assertSame(1, self::countAvailableMessages(['async' => $transport]));
    }

    public function testItMakesAZeroDelayMessageAvailableByMovingTheClock(): void
    {
        $clock = new MockClock();
        $transport = new InMemoryTransport(null, $clock);
        $transport->send(new Envelope(new DummyMessage(), [new DelayStamp(0)]));

        $advanced = self::advanceClockToNextDelayedMessage(['async' => $transport], $clock);

        self::assertEqualsWithDelta(0.0, $advanced, 0.001);
        self::assertSame(1, self::countAvailableMessages(['async' => $transport]));
    }

    public function testItMatchesTheExactFailureListRegardlessOfOrder(): void
    {
        $expectedFailures = [
            [LogicException::class => 7],
            [RuntimeException::class => 42],
            [RuntimeException::class => 42],
        ];
        $actualFailures = [
            new ErrorDetailsStamp(RuntimeException::class, 42, 'First'),
            new ErrorDetailsStamp(LogicException::class, 7, 'Second'),
            new ErrorDetailsStamp(RuntimeException::class, 42, 'Third'),
        ];

        $this->expectNotToPerformAssertions();

        self::assertMessageFailuresExactly($expectedFailures, $actualFailures);
    }

    public function testItMovesTheClockExactlyToTheDueTimeOfTheDelayedMessage(): void
    {
        $clock = new MockClock();
        $startTimestamp = (float) $clock->now()
            ->format('U.u');
        $transport = new InMemoryTransport(null, $clock);
        $transport->send(new Envelope(new DummyMessage(), [new DelayStamp(10_000)]));
        $clock->sleep(3);

        self::advanceClockToNextDelayedMessage(['async' => $transport], $clock);

        $nowTimestamp = (float) $clock->now()
            ->format('U.u');
        self::assertEqualsWithDelta(10.0, $nowTimestamp - $startTimestamp, 0.001);
        self::assertSame(1, self::countAvailableMessages(['async' => $transport]));
    }

    public function testItMovesTheClockToTheShortestDelayAcrossAllTransports(): void
    {
        $clock = new MockClock();
        $asyncTransport = new InMemoryTransport(null, $clock);
        $asyncTransport->send(new Envelope(new DummyMessage('later'), [new DelayStamp(640_000)]));
        $emailTransport = new InMemoryTransport(null, $clock);
        $emailTransport->send(new Envelope(new DummyMessage('soon'), [new DelayStamp(10_000)]));

        $advanced = self::advanceClockToNextDelayedMessage(
            ['async' => $asyncTransport, 'email_delivery' => $emailTransport],
            $clock
        );

        self::assertEqualsWithDelta(10.0, $advanced, 0.001);
        self::assertSame(0, self::countAvailableMessages(['async' => $asyncTransport]));
        self::assertSame(1, self::countAvailableMessages(['email_delivery' => $emailTransport]));
    }

    public function testItMovesTheClockToTheShortestDelayOnly(): void
    {
        $clock = new MockClock();
        $transport = new InMemoryTransport(null, $clock);
        $transport->send(new Envelope(new DummyMessage('soon'), [new DelayStamp(10_000)]));
        $transport->send(new Envelope(new DummyMessage('later'), [new DelayStamp(640_000)]));

        self::advanceClockToNextDelayedMessage(['async' => $transport], $clock);

        self::assertSame(1, self::countAvailableMessages(['async' => $transport]));
    }

    public function testItReportsNothingToWaitForWhenTransportIsDrained(): void
    {
        $transport = new InMemoryTransport();
        $envelope = $transport->send(new Envelope(new DummyMessage()));
        $transport->ack($envelope);

        $advanced = self::advanceClockToNextDelayedMessage(['async' => $transport], new MockClock());

        self::assertNull($advanced);
        self::assertSame([], self::getUnhandledEnvelopes($transport));
    }

    public function testItReportsNothingToWaitForWhenUnhandledMessageHasNoDelay(): void
    {
        $transport = new InMemoryTransport();
        $transport->send(new Envelope(new DummyMessage()));

        $advanced = self::advanceClockToNextDelayedMessage(['async' => $transport], new MockClock());

        self::assertNull($advanced);
    }

    public function testItReportsOnlyFailuresOfTheCurrentConsume(): void
    {
        [$messageBus] = $this->arrangeTwoTransportMessenger(self::mockTime());
        $expectedFailures = [
            [RuntimeException::class => 77],
            [RuntimeException::class => 77],
            [RuntimeException::class => 77],
            [RuntimeException::class => 77],
        ];
        $messageBus->dispatch(new DummyMessage());
        self::consumeAsyncMessages($expectedFailures, transportNames: ['async', 'email_delivery']);

        $messageBus->dispatch(new DummyMessage());

        self::consumeAsyncMessages($expectedFailures, transportNames: ['async', 'email_delivery']);
    }

    public function testItReportsStackTraceOfUnexpectedException(): void
    {
        $actualFailures = [ErrorDetailsStamp::create(new RuntimeException('Boom'))];

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage("Stack trace:\n#0 ");

        self::assertMessageFailures([], $actualFailures);
    }

    public function testItReportsThePreviousExceptionChainOfUnexpectedException(): void
    {
        $rootCause = new LogicException('The actual root cause');
        $actualFailures = [ErrorDetailsStamp::create(new RuntimeException('Wrapper', 0, $rootCause))];

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('The actual root cause');

        self::assertMessageFailures([], $actualFailures);
    }

    public function testItReportsUnexpectedFailuresWithTheLenientWordingOnBareCalls(): void
    {
        $this->arrangeTwoTransportMessenger(self::mockTime());
        /** @var \Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport $asyncTransport */
        $asyncTransport = self::getContainer()->get('messenger.transport.async');
        $asyncTransport->send(new Envelope(new FailingDummyMessage()));

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Unexpected exception thrown while handling a message');

        self::consumeAsyncMessages();
    }

    public function testItSucceedsWhenAHandlerRemovesMessagesOfAnotherTransport(): void
    {
        [$messageBus] = $this->arrangeTwoTransportMessenger(new MockClock());
        $messageBus->dispatch(new DummyMessage());
        $messageBus->dispatch(new FailingDummyMessage());
        $emailTransport = self::getTransport('email_delivery');
        $handlersLocator = new HandlersLocator([
            DummyMessage::class => [static function () use ($emailTransport): void {
                foreach ($emailTransport->get() as $envelope) {
                    $emailTransport->reject($envelope);
                }
            }],
        ]);
        self::$containerStub?->set(
            'messenger.routable_message_bus',
            new RoutableMessageBus(
                new Container(),
                new MessageBus([new HandleMessageMiddleware($handlersLocator)])
            )
        );

        self::consumeAsyncMessages(transportNames: ['async', 'email_delivery']);

        self::assertCount(1, self::getTransport('async')->getAcknowledged());
        self::assertCount(1, $emailTransport->getRejected());
    }

    public function testItSucceedsWhenExactListMatchesEveryAttempt(): void
    {
        $expectedFailures = [
            [RuntimeException::class => 13603],
            [RuntimeException::class => 13603],
            [RuntimeException::class => 13603],
            [RuntimeException::class => 13603],
        ];
        $actualFailures = [
            new ErrorDetailsStamp(RuntimeException::class, 13603, 'Attempt 1'),
            new ErrorDetailsStamp(RuntimeException::class, 13603, 'Attempt 2'),
            new ErrorDetailsStamp(RuntimeException::class, 13603, 'Attempt 3'),
            new ErrorDetailsStamp(RuntimeException::class, 13603, 'Attempt 4'),
        ];

        $this->expectNotToPerformAssertions();

        self::assertMessageFailuresExactly($expectedFailures, $actualFailures);
    }

    public function testItSucceedsWhenNothingFailedAndNothingWasExpected(): void
    {
        $actualFailures = [];

        self::assertMessageFailures([], $actualFailures);
    }

    public function testItSucceedsWhenTheSameExceptionWasThrownByEveryRetry(): void
    {
        $expectedFailures = [
            RuntimeException::class => 13603,
        ];
        $actualFailures = [
            new ErrorDetailsStamp(RuntimeException::class, 13603, 'Attempt 1'),
            new ErrorDetailsStamp(RuntimeException::class, 13603, 'Attempt 2'),
            new ErrorDetailsStamp(RuntimeException::class, 13603, 'Attempt 3'),
            new ErrorDetailsStamp(RuntimeException::class, 13603, 'Attempt 4'),
        ];

        self::assertMessageFailures($expectedFailures, $actualFailures);
    }

    public function testItSucceedsWhenTwoDifferentExceptionsWereExpected(): void
    {
        $expectedFailures = [
            LogicException::class => null,
            RuntimeException::class => 42,
        ];
        $actualFailures = [
            new ErrorDetailsStamp(RuntimeException::class, 42, 'First'),
            new ErrorDetailsStamp(LogicException::class, 7, 'Second'),
        ];

        self::assertMessageFailures($expectedFailures, $actualFailures);
    }

    public function testItSucceedsWithoutCheckingCodeWhenNullExpected(): void
    {
        $expectedFailures = [
            RuntimeException::class => null,
        ];
        $actualFailures = [new ErrorDetailsStamp(RuntimeException::class, 999, 'Any code goes')];

        self::assertMessageFailures($expectedFailures, $actualFailures);
    }

    public function testItTreatsRejectedMessagesAsHandled(): void
    {
        $transport = new InMemoryTransport();
        $acknowledged = $transport->send(new Envelope(new DummyMessage('acknowledged')));
        $rejected = $transport->send(new Envelope(new DummyMessage('rejected')));
        $transport->send(new Envelope(new DummyMessage('still waiting')));
        $transport->ack($acknowledged);
        $transport->reject($rejected);

        $unhandledEnvelopes = self::getUnhandledEnvelopes($transport);

        self::assertCount(1, $unhandledEnvelopes);
        /** @var \EonX\EasyTest\Tests\Fixture\Message\DummyMessage $message */
        $message = $unhandledEnvelopes[0]->getMessage();
        self::assertSame('still waiting', $message->getName());
    }

    protected static function getContainer(): Container
    {
        return self::$containerStub ?? parent::getContainer();
    }

    /**
     * @return array{
     *     0: \Symfony\Component\Messenger\MessageBus,
     *     1: \ArrayObject<int, string>,
     *     2: \ArrayObject<int, string>,
     * }
     */
    private function arrangeTwoTransportMessenger(ClockInterface $clock): array
    {
        $asyncTransport = new InMemoryTransport(null, $clock);
        $emailTransport = new InMemoryTransport(null, $clock);
        /** @var \ArrayObject<int, string> $handledLog */
        $handledLog = new ArrayObject();
        /** @var \ArrayObject<int, string> $failingHandledAtLog */
        $failingHandledAtLog = new ArrayObject();
        /** @var \Symfony\Component\Messenger\MessageBus|null $messageBus */
        $messageBus = null;

        $handlersLocator = new HandlersLocator([
            DummyMessage::class => [static function (DummyMessage $message) use ($handledLog, &$messageBus): void {
                $handledLog->append($message::class);
                $messageBus?->dispatch(new FailingDummyMessage());
            }],
            FailingDummyMessage::class => [static function (FailingDummyMessage $message) use (
                $handledLog,
                $failingHandledAtLog,
            ): void {
                $handledLog->append($message::class);
                $failingHandledAtLog->append(Carbon::now()->format('Y-m-d H:i:s'));

                throw new RuntimeException('boom', 77);
            }],
        ]);

        $sendersContainer = new Container();
        $sendersContainer->set('async', $asyncTransport);
        $sendersContainer->set('email_delivery', $emailTransport);
        $sendersLocator = new SendersLocator([
            DummyMessage::class => ['async'],
            FailingDummyMessage::class => ['email_delivery'],
        ], $sendersContainer);

        $messageBus = new MessageBus([
            new SendMessageMiddleware($sendersLocator),
            new HandleMessageMiddleware($handlersLocator),
        ]);

        $retryStrategyContainer = new Container();
        $retryStrategyContainer->set('async', new MultiplierRetryStrategy(3, 1000, 2, 0, 0));
        $retryStrategyContainer->set('email_delivery', new MultiplierRetryStrategy(3, 1000, 2, 0, 0));

        $eventDispatcher = new EventDispatcher();
        $eventDispatcher->addSubscriber(new AddErrorDetailsStampListener());
        $eventDispatcher->addSubscriber(
            new SendFailedMessageForRetryListener($sendersContainer, $retryStrategyContainer)
        );

        self::$containerStub = new Container();
        self::$containerStub->set('messenger.transport.async', $asyncTransport);
        self::$containerStub->set('messenger.transport.email_delivery', $emailTransport);
        self::$containerStub->set(
            'messenger.routable_message_bus',
            new RoutableMessageBus(new Container(), $messageBus)
        );
        self::$containerStub->set(EventDispatcherInterface::class, $eventDispatcher);
        self::$containerStub->set('messenger.listener.reset_services', new class implements EventSubscriberInterface {
            public static function getSubscribedEvents(): array
            {
                return [
                    WorkerRunningEvent::class => 'onWorkerRunning',
                ];
            }

            public function onWorkerRunning(): void {}
        });

        return [$messageBus, $handledLog, $failingHandledAtLog];
    }
}
