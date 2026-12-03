<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Messenger\Middleware;

use EonX\EasyLock\Common\Exception\ShouldRetryException;
use EonX\EasyLock\Common\Locker\Locker;
use EonX\EasyLock\Common\ValueObject\LockData;
use EonX\EasyLock\Messenger\Exception\LockContentionRetriesExhaustedException;
use EonX\EasyLock\Messenger\Middleware\ProcessWithLockMiddleware;
use EonX\EasyLock\Messenger\Stamp\LockContentionRetryStamp;
use EonX\EasyLock\Messenger\Stamp\LockNotAcquiredStamp;
use EonX\EasyLock\Messenger\Stamp\WithLockDataStamp;
use EonX\EasyLock\Tests\Stub\Generator\MessageGeneratorStub;
use EonX\EasyLock\Tests\Stub\Logger\LoggerStub;
use EonX\EasyLock\Tests\Stub\Message\WithLockDataMessageStub;
use EonX\EasyLock\Tests\Stub\Middleware\HandlerMiddlewareStub;
use EonX\EasyLock\Tests\Stub\Middleware\ThrowingMiddlewareStub;
use EonX\EasyLock\Tests\Stub\Sender\SenderStub;
use EonX\EasyLock\Tests\Stub\Stamp\ExcludedStampStub;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\LogLevel;
use RuntimeException;
use stdClass;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Lock\Store\InMemoryStore;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Middleware\StackMiddleware;
use Symfony\Component\Messenger\Retry\MultiplierRetryStrategy;
use Symfony\Component\Messenger\Stamp\ConsumedByWorkerStamp;
use Symfony\Component\Messenger\Stamp\DelayStamp;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;
use Symfony\Component\Messenger\Stamp\SentToFailureTransportStamp;
use Symfony\Component\Messenger\Stamp\TransportMessageIdStamp;
use Symfony\Component\Scheduler\Messenger\SchedulerTransport;

final class ProcessWithLockMiddlewareTest extends AbstractUnitTestCase
{
    private const RESOURCE = 'some-resource';

    private HandlerMiddlewareStub $handler;

    private Locker $locker;

    private LoggerStub $logger;

    private SenderStub $sender;

    protected function setUp(): void
    {
        $this->sender = new SenderStub();
        $this->handler = new HandlerMiddlewareStub();
        $this->locker = new Locker(new InMemoryStore());
        $this->logger = new LoggerStub();
    }

    /**
     * @see testItRethrowsWhenLockContentionRetryDoesNotApply
     */
    public static function provideEnvelopesWithoutLockContentionRetry(): iterable
    {
        $message = new WithLockDataMessageStub(LockData::create(self::RESOURCE, retry: true));

        yield 'message with a stamp excluded from the lock contention retry' => [
            new Envelope($message, [
                new ConsumedByWorkerStamp(),
                new ReceivedStamp('async'),
                new ExcludedStampStub(),
            ]),
        ];

        yield 'message retried from the failure transport' => [
            new Envelope($message, [
                new ConsumedByWorkerStamp(),
                new ReceivedStamp('async'),
                new SentToFailureTransportStamp('async'),
            ]),
        ];

        yield 'no received stamp' => [
            new Envelope($message, [
                new ConsumedByWorkerStamp(),
            ]),
        ];

        yield 'transport that is not in the transports of the lock contention retry' => [
            new Envelope($message, [
                new ConsumedByWorkerStamp(),
                new ReceivedStamp('other'),
            ]),
        ];

        yield 'transport that is not a sender' => [
            new Envelope($message, [
                new ConsumedByWorkerStamp(),
                new ReceivedStamp('receive-only'),
            ]),
        ];

        yield 'scheduler transport' => [
            new Envelope($message, [
                new ConsumedByWorkerStamp(),
                new ReceivedStamp('scheduler_default'),
            ]),
        ];

        yield 'unknown transport' => [
            new Envelope($message, [
                new ConsumedByWorkerStamp(),
                new ReceivedStamp('unknown'),
            ]),
        ];
    }

    /**
     * @see testItHandlesMessageWhenLockAcquired
     */
    public static function provideLockedEnvelopes(): iterable
    {
        yield 'message with lock data' => [
            new Envelope(
                new WithLockDataMessageStub(LockData::create(self::RESOURCE)),
                [new ConsumedByWorkerStamp()]
            ),
        ];

        yield 'envelope with lock data stamp' => [
            new Envelope(
                new stdClass(),
                [new ConsumedByWorkerStamp(), new WithLockDataStamp(self::RESOURCE)]
            ),
        ];
    }

    /**
     * @see testItDoesNotParticipate
     */
    public static function provideNotParticipatingEnvelopes(): iterable
    {
        yield 'message without lock data' => [
            new Envelope(new stdClass(), [new ConsumedByWorkerStamp()]),
        ];

        yield 'message with lock data not consumed by worker' => [
            new Envelope(new WithLockDataMessageStub(LockData::create(self::RESOURCE))),
        ];

        yield 'envelope with lock data stamp not consumed by worker' => [
            new Envelope(new stdClass(), [new WithLockDataStamp(self::RESOURCE)]),
        ];
    }

    #[DataProvider('provideNotParticipatingEnvelopes')]
    public function testItDoesNotParticipate(Envelope $envelope): void
    {
        // Lock is held, so the handler is called only if the middleware does not participate
        $lock = $this->locker->createLock(self::RESOURCE);
        $lock->acquire();

        $result = $this->createMiddleware()
            ->handle($envelope, new StackMiddleware($this->handler));

        self::assertSame(1, $this->handler->getHandleCallCount());
        self::assertNotNull($result->last(HandledStamp::class));
        self::assertNull($result->last(LockNotAcquiredStamp::class));
        self::assertSame([], $this->logger->getRecords());

        $lock->release();
    }

    public function testItDropsMessageAndLogsWhenLockNotAcquired(): void
    {
        $lock = $this->locker->createLock(self::RESOURCE);
        $lock->acquire();
        $envelope = new Envelope(
            new WithLockDataMessageStub(LockData::create(self::RESOURCE, 600.0)),
            [new ConsumedByWorkerStamp(), new ReceivedStamp('async'), new TransportMessageIdStamp('message-id')]
        );

        $result = $this->createMiddleware(LogLevel::ERROR)
            ->handle($envelope, new StackMiddleware($this->handler));

        self::assertSame(0, $this->handler->getHandleCallCount());
        self::assertNull($result->last(HandledStamp::class));
        $stamp = $result->last(LockNotAcquiredStamp::class);
        self::assertInstanceOf(LockNotAcquiredStamp::class, $stamp);
        self::assertSame(self::RESOURCE, $stamp->getResource());
        self::assertSame(600.0, $stamp->getTtl());
        $records = $this->logger->getRecords();
        self::assertCount(1, $records);
        self::assertSame(LogLevel::ERROR, $records[0]['level']);
        self::assertSame([
            'class' => WithLockDataMessageStub::class,
            'message_id' => 'message-id',
            'resource' => self::RESOURCE,
            'transport' => 'async',
            'ttl' => 600.0,
        ], $records[0]['context']);

        $lock->release();
    }

    public function testItDropsMessageAndLogsWithDefaultsWhenLockNotAcquiredAndNoTransportStamps(): void
    {
        $lock = $this->locker->createLock(self::RESOURCE);
        $lock->acquire();
        $envelope = new Envelope(new stdClass(), [new ConsumedByWorkerStamp(), new WithLockDataStamp(self::RESOURCE)]);

        $result = $this->createMiddleware()
            ->handle($envelope, new StackMiddleware($this->handler));

        self::assertSame(0, $this->handler->getHandleCallCount());
        self::assertInstanceOf(LockNotAcquiredStamp::class, $result->last(LockNotAcquiredStamp::class));
        $records = $this->logger->getRecords();
        self::assertCount(1, $records);
        self::assertSame(LogLevel::WARNING, $records[0]['level']);
        self::assertSame([
            'class' => stdClass::class,
            'message_id' => null,
            'resource' => self::RESOURCE,
            'transport' => null,
            'ttl' => LockData::DEFAULT_TTL,
        ], $records[0]['context']);

        $lock->release();
    }

    #[DataProvider('provideLockedEnvelopes')]
    public function testItHandlesMessageWhenLockAcquired(Envelope $envelope): void
    {
        $result = $this->createMiddleware()
            ->handle($envelope, new StackMiddleware($this->handler));

        self::assertSame(1, $this->handler->getHandleCallCount());
        self::assertNotNull($result->last(HandledStamp::class));
        self::assertNull($result->last(LockNotAcquiredStamp::class));
        self::assertSame([], $this->logger->getRecords());
        // Lock is released after handling
        self::assertTrue($this->locker->createLock(self::RESOURCE)->acquire());
    }

    public function testItRethrowsShouldRetryExceptionWithoutLockData(): void
    {
        // Not thrown by the locker, so it is not known which lock is busy
        $envelope = new Envelope(new stdClass(), [new ConsumedByWorkerStamp(), new ReceivedStamp('async')]);
        $exception = new ShouldRetryException('Thrown by a handler');

        try {
            $this->createMiddlewareWithLockContentionRetry()
                ->handle($envelope, new StackMiddleware(new ThrowingMiddlewareStub($exception)));

            self::fail(\sprintf('%s was not thrown', ShouldRetryException::class));
        } catch (ShouldRetryException $thrownException) {
            self::assertSame($exception, $thrownException);
            self::assertSame([], $this->sender->getSentEnvelopes());
            self::assertSame([], $this->logger->getRecords());
        }
    }

    public function testItRethrowsWhenHandlerFailedWithAnotherException(): void
    {
        $envelope = new Envelope(new stdClass(), [new ConsumedByWorkerStamp(), new ReceivedStamp('async')]);
        $exception = new HandlerFailedException($envelope, [
            ShouldRetryException::forLockData(LockData::create(self::RESOURCE, retry: true)),
            new RuntimeException('Real error'),
        ]);

        try {
            $this->createMiddlewareWithLockContentionRetry()
                ->handle($envelope, new StackMiddleware(new ThrowingMiddlewareStub($exception)));

            self::fail(\sprintf('%s was not thrown', HandlerFailedException::class));
        } catch (HandlerFailedException $thrownException) {
            self::assertSame($exception, $thrownException);
            self::assertSame([], $this->sender->getSentEnvelopes());
        }
    }

    #[DataProvider('provideEnvelopesWithoutLockContentionRetry')]
    public function testItRethrowsWhenLockContentionRetryDoesNotApply(Envelope $envelope): void
    {
        $lock = $this->locker->createLock(self::RESOURCE);
        $lock->acquire();

        try {
            $this->createMiddlewareWithLockContentionRetry()
                ->handle($envelope, new StackMiddleware($this->handler));

            self::fail(\sprintf('%s was not thrown', ShouldRetryException::class));
        } catch (ShouldRetryException) {
            self::assertSame([], $this->sender->getSentEnvelopes());
            self::assertSame([], $this->logger->getRecords());
        } finally {
            $lock->release();
        }
    }

    public function testItSendsMessageForLockContentionRetryWhenHandlerThrowsShouldRetryException(): void
    {
        // The message has no lock data, the lock is acquired inside one of its handlers
        $envelope = new Envelope(new stdClass(), [new ConsumedByWorkerStamp(), new ReceivedStamp('async')]);
        $exception = new HandlerFailedException(
            $envelope->with(new HandledStamp('result', 'first-handler')),
            [ShouldRetryException::forLockData(LockData::create('handler-resource', 60.0, true))]
        );

        $result = $this->createMiddlewareWithLockContentionRetry()
            ->handle($envelope, new StackMiddleware(new ThrowingMiddlewareStub($exception)));

        $sentEnvelopes = $this->sender->getSentEnvelopes();
        self::assertCount(1, $sentEnvelopes);
        // The handler that already handled the message is not called again on retry
        self::assertSame('first-handler', $sentEnvelopes[0]->last(HandledStamp::class)?->getHandlerName());
        self::assertSame(1, $sentEnvelopes[0]->last(LockContentionRetryStamp::class)?->getRetryCount());
        $stamp = $result->last(LockNotAcquiredStamp::class);
        self::assertInstanceOf(LockNotAcquiredStamp::class, $stamp);
        self::assertSame('handler-resource', $stamp->getResource());
        self::assertSame(60.0, $stamp->getTtl());
    }

    public function testItSendsMessageForLockContentionRetryWhenNestedHandlerThrowsShouldRetryException(): void
    {
        // A handler dispatches another message, and the handler of this other message does not acquire its lock
        $envelope = new Envelope(new stdClass(), [new ConsumedByWorkerStamp(), new ReceivedStamp('async')]);
        $nestedException = new HandlerFailedException(
            new Envelope(new stdClass()),
            [ShouldRetryException::forLockData(LockData::create('nested-resource', 60.0, true))]
        );
        $exception = new HandlerFailedException($envelope, [$nestedException]);

        $result = $this->createMiddlewareWithLockContentionRetry()
            ->handle($envelope, new StackMiddleware(new ThrowingMiddlewareStub($exception)));

        self::assertCount(1, $this->sender->getSentEnvelopes());
        self::assertSame('nested-resource', $result->last(LockNotAcquiredStamp::class)?->getResource());
    }

    public function testItSendsMessageForLockContentionRetryWithItsOwnRetryCount(): void
    {
        $lock = $this->locker->createLock(self::RESOURCE);
        $lock->acquire();
        $envelope = new Envelope(
            new WithLockDataMessageStub(LockData::create(self::RESOURCE, 600.0, true)),
            [
                new ConsumedByWorkerStamp(),
                new ReceivedStamp('async'),
                new TransportMessageIdStamp('message-id'),
                // The message already failed 3 times with real errors and waited for the lock 2 times
                new RedeliveryStamp(3),
                new DelayStamp(123),
                new LockContentionRetryStamp(2, 3),
            ]
        );

        $result = $this->createMiddlewareWithLockContentionRetry()
            ->handle($envelope, new StackMiddleware($this->handler));

        self::assertSame(0, $this->handler->getHandleCallCount());
        $sentEnvelopes = $this->sender->getSentEnvelopes();
        self::assertCount(1, $sentEnvelopes);
        // Delay is 1000 ms with multiplier 2 and no jitter: 1000, 2000, 4000
        self::assertCount(1, $sentEnvelopes[0]->all(DelayStamp::class));
        self::assertSame(4000, $sentEnvelopes[0]->last(DelayStamp::class)?->getDelay());
        self::assertCount(1, $sentEnvelopes[0]->all(LockContentionRetryStamp::class));
        self::assertSame(3, $sentEnvelopes[0]->last(LockContentionRetryStamp::class)?->getRetryCount());
        self::assertSame(3, $sentEnvelopes[0]->last(LockContentionRetryStamp::class)->getRedeliveryCount());
        // The retry count for real errors is not changed
        self::assertCount(1, $sentEnvelopes[0]->all(RedeliveryStamp::class));
        self::assertSame(3, $sentEnvelopes[0]->last(RedeliveryStamp::class)?->getRetryCount());
        self::assertNull($result->last(HandledStamp::class));
        $stamp = $result->last(LockNotAcquiredStamp::class);
        self::assertInstanceOf(LockNotAcquiredStamp::class, $stamp);
        self::assertSame(self::RESOURCE, $stamp->getResource());
        self::assertSame(600.0, $stamp->getTtl());
        $records = $this->logger->getRecords();
        self::assertCount(1, $records);
        self::assertSame(LogLevel::WARNING, $records[0]['level']);
        self::assertSame([
            'class' => WithLockDataMessageStub::class,
            'message_id' => 'message-id',
            'resource' => self::RESOURCE,
            'transport' => 'async',
            'ttl' => 600.0,
            'delay' => 4000,
            'retry_count' => 3,
        ], $records[0]['context']);

        $lock->release();
    }

    public function testItStartsLockContentionRetriesAgainAfterRetryForRealError(): void
    {
        $lock = $this->locker->createLock(self::RESOURCE);
        $lock->acquire();
        $envelope = new Envelope(
            new WithLockDataMessageStub(LockData::create(self::RESOURCE, retry: true)),
            [
                new ConsumedByWorkerStamp(),
                new ReceivedStamp('async'),
                // The message used all its lock contention retries, then failed with a real error and was retried
                new LockContentionRetryStamp(3, 0),
                new RedeliveryStamp(1),
            ]
        );

        $this->createMiddlewareWithLockContentionRetry()
            ->handle($envelope, new StackMiddleware($this->handler));

        $sentEnvelopes = $this->sender->getSentEnvelopes();
        self::assertCount(1, $sentEnvelopes);
        self::assertSame(1000, $sentEnvelopes[0]->last(DelayStamp::class)?->getDelay());
        self::assertSame(1, $sentEnvelopes[0]->last(LockContentionRetryStamp::class)?->getRetryCount());
        self::assertSame(1, $sentEnvelopes[0]->last(LockContentionRetryStamp::class)->getRedeliveryCount());

        $lock->release();
    }

    public function testItThrowsHandlerFailedExceptionWithEnvelopeWhenHandlerLockContentionRetriesExhausted(): void
    {
        $envelope = new Envelope(
            new stdClass(),
            [new ConsumedByWorkerStamp(), new ReceivedStamp('async'), new LockContentionRetryStamp(3)]
        );
        $exception = new HandlerFailedException(
            $envelope->with(new HandledStamp('result', 'first-handler')),
            [ShouldRetryException::forLockData(LockData::create('handler-resource', 60.0, true))]
        );

        try {
            $this->createMiddlewareWithLockContentionRetry()
                ->handle($envelope, new StackMiddleware(new ThrowingMiddlewareStub($exception)));

            self::fail(\sprintf('%s was not thrown', HandlerFailedException::class));
        } catch (HandlerFailedException $thrownException) {
            $wrappedExceptions = $thrownException->getWrappedExceptions();
            self::assertCount(1, $wrappedExceptions);
            self::assertInstanceOf(LockContentionRetriesExhaustedException::class, \reset($wrappedExceptions));
            // The handler that already handled the message is not called again on a manual retry
            self::assertSame(
                'first-handler',
                $thrownException->getEnvelope()
                    ->last(HandledStamp::class)?->getHandlerName()
            );
            self::assertSame([], $this->sender->getSentEnvelopes());
        }
    }

    public function testItThrowsShouldRetryExceptionWhenLockNotAcquiredAndRetryEnabled(): void
    {
        $lock = $this->locker->createLock(self::RESOURCE);
        $lock->acquire();
        $envelope = new Envelope(
            new WithLockDataMessageStub(LockData::create(self::RESOURCE, retry: true)),
            [new ConsumedByWorkerStamp()]
        );

        try {
            $this->createMiddleware()
                ->handle($envelope, new StackMiddleware($this->handler));

            self::fail(\sprintf('%s was not thrown', ShouldRetryException::class));
        } catch (ShouldRetryException) {
            self::assertSame(0, $this->handler->getHandleCallCount());
            self::assertSame([], $this->logger->getRecords());
        } finally {
            $lock->release();
        }
    }

    public function testItThrowsUnrecoverableExceptionWhenLockContentionRetriesExhausted(): void
    {
        $lock = $this->locker->createLock(self::RESOURCE);
        $lock->acquire();
        $envelope = new Envelope(
            new WithLockDataMessageStub(LockData::create(self::RESOURCE, retry: true)),
            [new ConsumedByWorkerStamp(), new ReceivedStamp('async'), new LockContentionRetryStamp(3)]
        );

        try {
            $this->createMiddlewareWithLockContentionRetry()
                ->handle($envelope, new StackMiddleware($this->handler));

            self::fail(\sprintf('%s was not thrown', LockContentionRetriesExhaustedException::class));
        } catch (LockContentionRetriesExhaustedException $exception) {
            self::assertSame(
                'The lock "some-resource" is still acquired after 3 lock contention retries.',
                $exception->getMessage()
            );
            self::assertInstanceOf(ShouldRetryException::class, $exception->getPrevious());
            self::assertSame([], $this->sender->getSentEnvelopes());
        } finally {
            $lock->release();
        }
    }

    private function createMiddleware(?string $logLevel = null): ProcessWithLockMiddleware
    {
        $middleware = $logLevel === null
            ? new ProcessWithLockMiddleware($this->logger)
            : new ProcessWithLockMiddleware($this->logger, $logLevel);
        $middleware->setLocker($this->locker);

        return $middleware;
    }

    private function createMiddlewareWithLockContentionRetry(): ProcessWithLockMiddleware
    {
        $middleware = new ProcessWithLockMiddleware(
            $this->logger,
            LogLevel::WARNING,
            new ServiceLocator([
                'async' => fn (): SenderStub => $this->sender,
                'other' => fn (): SenderStub => $this->sender,
                // A transport that can receive messages, but cannot send them
                'receive-only' => static fn (): stdClass => new stdClass(),
                // A transport that is a sender, but its send() method always throws
                'scheduler_default' => static fn (): SchedulerTransport => new SchedulerTransport(
                    new MessageGeneratorStub()
                ),
            ]),
            new MultiplierRetryStrategy(maxRetries: 3, delayMilliseconds: 1000, multiplier: 2, jitter: 0.0),
            [ExcludedStampStub::class],
            // 'unknown' is not in the sender locator
            ['async', 'receive-only', 'scheduler_default', 'unknown']
        );
        $middleware->setLocker($this->locker);

        return $middleware;
    }
}
