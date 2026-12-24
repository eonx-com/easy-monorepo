<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application\Messenger\SqsHandler;

use Bref\Context\Context;
use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyServerless\Messenger\SqsHandler\SqsHandler;
use EonX\EasyServerless\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyServerless\Tests\Fixture\App\Checker\SomeStateChecker;
use EonX\EasyServerless\Tests\Fixture\App\Factory\SqsResponseFactory;
use EonX\EasyServerless\Tests\Fixture\App\Listener\WorkerMessageListener;
use EonX\EasyServerless\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyServerless\Tests\Fixture\App\MessageHandler\SomeMessageHandler;
use EonX\EasyServerless\Tests\Fixture\App\Resetter\SomeResetter;
use EonX\EasyServerless\Tests\Stub\ErrorHandler\ErrorHandler\ErrorHandlerStub;
use LogicException;
use Monolog\Handler\TestHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use RuntimeException;
use Symfony\Component\Messenger\Bridge\AmazonSqs\Transport\AmazonSqsReceivedStamp;
use Symfony\Component\Messenger\Bridge\AmazonSqs\Transport\AmazonSqsXrayTraceHeaderStamp;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Exception\RecoverableMessageHandlingException;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\Stamp\BusNameStamp;
use Symfony\Component\Messenger\Stamp\ConsumedByWorkerStamp;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Stamp\TransportMessageIdStamp;
use Throwable;

#[WithEnvironmentVariable('AWS_ACCESS_KEY_ID', 'some-access-key-id')]
#[WithEnvironmentVariable('AWS_REGION', 'ap-southeast-2')]
#[WithEnvironmentVariable('AWS_SECRET_ACCESS_KEY', 'some-secret-access-key')]
final class SqsHandlerTest extends AbstractApplicationTestCase
{
    /**
     * @see testHandleSucceedsWithTypeInMessageAttributes
     */
    public static function provideMessageAttributes(): iterable
    {
        yield 'attribute for each header' => [
            [
                'some-binary' => [
                    'binaryValue' => 'some-value',
                    'dataType' => 'Binary',
                ],
                'type' => [
                    'dataType' => 'String',
                    'stringValue' => SomeMessage::class,
                ],
            ],
        ];

        yield 'one attribute for all headers' => [
            [
                'X-Symfony-Messenger' => [
                    'dataType' => 'String',
                    'stringValue' => \json_encode(['type' => SomeMessage::class], \JSON_THROW_ON_ERROR),
                ],
            ],
        ];
    }

    /**
     * @see testHandleUsesRetryDelayOfRecoverableThrowable
     */
    public static function provideRecoverableThrowables(): iterable
    {
        yield 'first handler fails with a retry delay' => [
            new RecoverableMessageHandlingException('First', retryDelay: 30000),
            null,
            30,
        ];

        yield 'first handler fails with a shorter retry delay' => [
            new RecoverableMessageHandlingException('First', retryDelay: 20000),
            new RecoverableMessageHandlingException('Second', retryDelay: 30000),
            20,
        ];

        yield 'only the second handler fails with a retry delay' => [
            new RuntimeException('First'),
            new RecoverableMessageHandlingException('Second', retryDelay: 45000),
            45,
        ];

        yield 'retry delay is limited' => [
            new RecoverableMessageHandlingException('First', retryDelay: 50000000),
            null,
            42000,
        ];

        yield 'retry delay is rounded up' => [
            new RecoverableMessageHandlingException('First', retryDelay: 1500),
            null,
            2,
        ];

        yield 'second handler fails with a shorter retry delay' => [
            new RecoverableMessageHandlingException('First', retryDelay: 30000),
            new RecoverableMessageHandlingException('Second', retryDelay: 20000),
            20,
        ];

        yield 'second handler makes an unrecoverable failure recoverable' => [
            new UnrecoverableMessageHandlingException('First'),
            new RecoverableMessageHandlingException('Second', retryDelay: 10000),
            10,
        ];
    }

    public function testHandleAcknowledgesMessageRejectedByListener(): void
    {
        self::getService(WorkerMessageListener::class)->reject();

        $result = self::handleRecords([self::createRecord('some-name')]);

        self::assertNull($result);
        self::assertSame([], self::getService(SomeMessageHandler::class)->getHandledNames());
    }

    public function testHandleAcknowledgesMessageWhenAllHandlersFailWithUnrecoverableThrowable(): void
    {
        self::getService(SomeMessageHandler::class)->failFor(
            'some-name',
            new UnrecoverableMessageHandlingException('First'),
            new UnrecoverableMessageHandlingException('Second')
        );

        $result = self::handleRecords([self::createRecord('some-name')]);

        self::assertNull($result);
        self::assertFalse(self::getService(WorkerMessageListener::class)->getLastFailedEvent()->willRetry());
        self::assertTrue(
            self::getService(TestHandler::class)->hasErrorThatContains('explicitly marked as unrecoverable')
        );
    }

    public function testHandleAddsTraceIdOfInvocationToMessage(): void
    {
        self::handleRecords([self::createRecord('some-name')], self::createContext(traceId: 'some-trace-id'));

        $stamp = self::getService(WorkerMessageListener::class)->getLastReceivedEvent()
            ->getEnvelope()
            ->last(AmazonSqsXrayTraceHeaderStamp::class);

        self::assertInstanceOf(AmazonSqsXrayTraceHeaderStamp::class, $stamp);
        self::assertSame('some-trace-id', $stamp->getTraceId());
    }

    public function testHandleChangesVisibilityTimeoutAfterFailedBatch(): void
    {
        self::getService(SqsResponseFactory::class)->failNext();

        self::handleRecords(
            \array_map(
                static fn(int $number): array => self::createRecord('name-' . $number),
                \range(1, 11)
            ),
            self::createContext(remainingTimeInMilliseconds: 1500)
        );

        self::assertSame(['name-11' => 1], self::getVisibilityTimeouts());
    }

    public function testHandleChangesVisibilityTimeoutInBatchesOfTen(): void
    {
        $names = \array_map(static fn(int $number): string => 'name-' . $number, \range(1, 11));

        self::handleRecords(
            \array_map(self::createRecord(...), $names),
            self::createContext(remainingTimeInMilliseconds: 1500)
        );

        $requests = self::getService(SqsResponseFactory::class)->getRequests();
        self::assertSame(
            [\array_fill_keys(\array_slice($names, 0, 10), 1), ['name-11' => 1]],
            \array_column($requests, 'visibilityTimeouts')
        );
        self::assertSame(
            ['https://sqs.ap-southeast-2.amazonaws.com/123456789012/some-queue'],
            \array_values(\array_unique(\array_column($requests, 'queueUrl')))
        );
    }

    public function testHandleChecksStateWithEachStateChecker(): void
    {
        /** @var \Doctrine\ORM\EntityManagerInterface $entityManager */
        $entityManager = self::getService(ManagerRegistry::class)->getManager();
        $entityManager->close();

        $this->expectExceptionObject(
            new RuntimeException('Entity manager "default" is closed, application state is compromised.')
        );

        self::getService(SqsHandler::class)->handle(['Records' => []], self::createContext());
    }

    public function testHandleDoesNotFailWhenVisibilityTimeoutCannotBeChanged(): void
    {
        self::getService(SomeMessageHandler::class)->failFor('some-name', new RuntimeException('Some failure'));
        self::getService(SqsResponseFactory::class)->failNext();

        $result = self::handleRecords([self::createRecord('some-name')]);

        self::assertSame(self::createFailures('some-name'), $result);
        self::assertTrue(self::getService(TestHandler::class)->hasWarningThatContains(
            'Failed to change visibility timeout for failed SQS records'
        ));
    }

    public function testHandleDoesNotSkipFailedGroupInStandardQueueAfterFifoQueue(): void
    {
        self::getService(SomeMessageHandler::class)->failFor('second', new RuntimeException('Some failure'));
        self::handleRecords([self::createRecord('first', 'some-queue.fifo', 'some-group')]);

        self::handleRecords([
            self::createRecord('second', 'some-queue', 'some-group'),
            self::createRecord('third', 'some-queue', 'some-group'),
        ]);

        self::assertSame(['first', 'second', 'third'], self::getService(SomeMessageHandler::class)->getHandledNames());
    }

    public function testHandleForgetsFailuresOfPreviousInvocation(): void
    {
        self::getService(SomeMessageHandler::class)->failFor('first', new RuntimeException('Some failure'));
        self::getService(SomeMessageHandler::class)->failFor('second', new RuntimeException('Some failure'));
        self::handleRecords([self::createRecord('first', 'some-queue.fifo', 'some-group')]);

        $result = self::handleRecords([
            self::createRecord('second', 'some-queue.fifo', 'another-group'),
            self::createRecord('third', 'some-queue.fifo', 'some-group'),
        ]);

        self::assertSame(self::createFailures('second'), $result);
        self::assertSame(['first', 'second', 'third'], self::getService(SomeMessageHandler::class)->getHandledNames());
        self::assertSame(
            [['first'], ['second']],
            \array_map(
                static fn(array $request): array => \array_keys($request['visibilityTimeouts']),
                self::getService(SqsResponseFactory::class)->getRequests()
            )
        );
    }

    public function testHandleKeepsStampsAddedByListener(): void
    {
        self::getService(WorkerMessageListener::class)->addStamp(new BusNameStamp('some-bus'));

        self::handleRecords([self::createRecord('some-name')]);

        $stamp = self::getService(WorkerMessageListener::class)->getLastHandledEvent()
            ->getEnvelope()
            ->last(BusNameStamp::class);
        self::assertSame('some-bus', $stamp?->getBusName());
    }

    public function testHandlePassesEnvelopeOfThrowableToFailedEvent(): void
    {
        self::getService(SomeMessageHandler::class)->failFor('some-name', null, new RuntimeException('Second'));

        self::handleRecords([self::createRecord('some-name')]);

        $stamps = self::getService(WorkerMessageListener::class)->getLastFailedEvent()
            ->getEnvelope()
            ->all(HandledStamp::class);
        self::assertCount(1, $stamps);
    }

    public function testHandlePassesThrowableToFailedEvent(): void
    {
        $throwable = new RuntimeException('Some failure');
        self::getService(SomeMessageHandler::class)->failFor('some-name', $throwable);

        self::handleRecords([self::createRecord('some-name')]);

        $failedEvent = self::getService(WorkerMessageListener::class)->getLastFailedEvent();
        self::assertInstanceOf(HandlerFailedException::class, $failedEvent->getThrowable());
        self::assertSame($throwable, $failedEvent->getThrowable()->getPrevious());
        self::assertTrue($failedEvent->willRetry());
    }

    public function testHandleReportsMessageWithInvalidHeaders(): void
    {
        $record = self::createRecord('some-name');
        $record['messageAttributes'] = [
            'X-Symfony-Messenger' => [
                'dataType' => 'String',
                'stringValue' => 'not a json',
            ],
        ];

        $result = self::handleRecords([$record]);

        /** @var \EonX\EasyServerless\Tests\Stub\ErrorHandler\ErrorHandler\ErrorHandlerStub $errorHandler */
        $errorHandler = self::getService(ErrorHandlerInterface::class);
        self::assertNull($result);
        self::assertInstanceOf(ErrorHandlerStub::class, $errorHandler);
        $throwables = $errorHandler->getReportedThrowables();
        self::assertCount(1, $throwables);
        self::assertTrue(self::getService(TestHandler::class)->hasError([
            'context' => [
                'error' => $throwables[0]->getMessage(),
            ],
            'message' => 'Error while decoding message into Envelope',
        ]));
    }

    public function testHandleResetsServicesAfterListenersOfEachRecord(): void
    {
        self::handleRecords([self::createRecord('first'), self::createRecord('second')]);

        self::assertSame([0, 1], self::getService(WorkerMessageListener::class)->getResetCountsOnDispatched());
        self::assertSame(2, self::getService(SomeResetter::class)->getResetCount());
    }

    public function testHandleRetriesWhenListenerFailsWithRecoverableThrowable(): void
    {
        self::getService(WorkerMessageListener::class)
            ->failWith(new RecoverableMessageHandlingException('Some failure', retryDelay: 25000));

        $result = self::handleRecords([self::createRecord('some-name')]);

        self::assertSame(self::createFailures('some-name'), $result);
        self::assertSame(['some-name' => 25], self::getVisibilityTimeouts());
    }

    public function testHandleSkipsMessagesBelowConfiguredTimeoutThreshold(): void
    {
        $result = self::getCustomTransportSqsHandler()->handle(
            ['Records' => [self::createRecord('some-name')]],
            self::createContext(remainingTimeInMilliseconds: 50000)
        );

        self::assertSame(self::createFailures('some-name'), $result);
        self::assertSame([], self::getService(SomeMessageHandler::class)->getHandledNames());
    }

    public function testHandleSkipsMessagesOfFailedGroupInFifoQueue(): void
    {
        self::getService(SomeMessageHandler::class)->failFor('first', new RuntimeException('Some failure'));

        $result = self::handleRecords([
            self::createRecord('first', 'some-queue.fifo', 'some-group'),
            self::createRecord('second', 'some-queue.fifo', 'some-group'),
            self::createRecord('third', 'some-queue.fifo', 'another-group'),
        ]);

        self::assertSame(self::createFailures('first', 'second'), $result);
        self::assertSame(['first', 'third'], self::getService(SomeMessageHandler::class)->getHandledNames());
        self::assertTrue(self::getService(TestHandler::class)->hasDebugThatContains(
            'Skipping MessageId "second" from MessageGroupId "some-group" due to previous failure in the same group'
        ));
    }

    public function testHandleSkipsMessagesWhenInvocationIsAboutToTimeout(): void
    {
        $result = self::handleRecords(
            [self::createRecord('some-name')],
            self::createContext(remainingTimeInMilliseconds: 1500)
        );

        self::assertSame(self::createFailures('some-name'), $result);
        self::assertSame([], self::getService(SomeMessageHandler::class)->getHandledNames());
        self::assertTrue(self::getService(TestHandler::class)->hasDebugThatMatches(
            '/Skipping MessageId "some-name" because remaining Lambda time \(-?\d+ ms\) is below threshold \(1000 ms\)/'
        ));
    }

    #[DataProvider('provideMessageAttributes')]
    public function testHandleSucceedsWithTypeInMessageAttributes(array $messageAttributes): void
    {
        $record = self::createRecord('some-name');
        $record['messageAttributes'] = $messageAttributes;

        $result = self::handleRecords([$record]);

        self::assertNull($result);
        self::assertSame(['some-name'], self::getService(SomeMessageHandler::class)->getHandledNames());
    }

    public function testHandleThrowsOriginalThrowableByDefault(): void
    {
        $expectedThrowable = new LogicException('Some failure');
        self::getService(SomeMessageHandler::class)->failFor('some-name', $expectedThrowable);
        $throwable = null;

        try {
            self::getService(SqsHandler::class)->handle(
                ['Records' => [self::createRecord('some-name')]],
                self::createContext()
            );
        } catch (Throwable $throwable) {
        }

        self::assertSame($expectedThrowable, $throwable);
    }

    public function testHandleThrowsWithoutHandlingMessageWhenStateIsNotValid(): void
    {
        self::getService(SomeStateChecker::class)->invalidate();
        $throwable = null;

        try {
            self::getService(SqsHandler::class)->handle(
                ['Records' => [self::createRecord('some-name')]],
                self::createContext()
            );
        } catch (Throwable $throwable) {
        }

        self::assertSame('Some state is not valid.', $throwable?->getMessage());
        self::assertSame([], self::getService(SomeMessageHandler::class)->getHandledNames());
        self::assertSame(['some-name' => 1], self::getVisibilityTimeouts());
        self::assertTrue(self::getService(TestHandler::class)->hasDebugThatContains(
            'Skipping MessageId "some-name" because state check failed: Some state is not valid.'
        ));
    }

    public function testHandleUsesQueueUrlAndReceiptHandleOfRecord(): void
    {
        self::getService(SomeMessageHandler::class)->failFor('first', new RuntimeException('Some failure'));
        self::getService(SomeMessageHandler::class)->failFor('second', new RuntimeException('Some failure'));

        self::handleRecords([self::createRecord('first'), self::createRecord('second')]);

        $requests = self::getService(SqsResponseFactory::class)->getRequests();
        self::assertCount(1, $requests);
        self::assertSame('https://sqs.ap-southeast-2.amazonaws.com/', $requests[0]['url']);
        self::assertSame(
            'https://sqs.ap-southeast-2.amazonaws.com/123456789012/some-queue',
            $requests[0]['queueUrl']
        );
        self::assertSame(
            [
                'first' => 'receipt-handle-of-first',
                'second' => 'receipt-handle-of-second',
            ],
            $requests[0]['receiptHandles']
        );
    }

    #[DataProvider('provideRecoverableThrowables')]
    public function testHandleUsesRetryDelayOfRecoverableThrowable(
        Throwable $first,
        ?Throwable $second,
        int $expectedVisibilityTimeout,
    ): void {
        self::getService(SomeMessageHandler::class)->failFor('some-name', $first, $second);

        $result = self::handleRecords([self::createRecord('some-name')]);

        self::assertSame(self::createFailures('some-name'), $result);
        self::assertSame(['some-name' => $expectedVisibilityTimeout], self::getVisibilityTimeouts());
    }

    public function testHandleUsesRetryStrategyOfTransport(): void
    {
        self::getService(SomeMessageHandler::class)->failFor('some-name', new RuntimeException('Some failure'));

        self::getCustomTransportSqsHandler()->handle(
            ['Records' => [self::createRecord('some-name')]],
            self::createContext()
        );

        self::assertEqualsWithDelta(50, self::getVisibilityTimeouts()['some-name'], 10);
        self::assertSame(
            'custom',
            self::getService(WorkerMessageListener::class)->getLastFailedEvent()
                ->getReceiverName()
        );
    }

    public function testHandleUsesTransportNameAndMessageIdInEvents(): void
    {
        self::getCustomTransportSqsHandler()->handle(
            ['Records' => [self::createRecord('some-name')]],
            self::createContext()
        );

        $listener = self::getService(WorkerMessageListener::class);
        $envelope = $listener->getLastReceivedEvent()
            ->getEnvelope();
        self::assertSame('custom', $listener->getLastReceivedEvent()->getReceiverName());
        self::assertSame('custom', $listener->getLastHandledEvent()->getReceiverName());
        self::assertSame('custom', $envelope->last(ReceivedStamp::class)?->getTransportName());
        self::assertSame('some-name', $envelope->last(AmazonSqsReceivedStamp::class)?->getId());
        self::assertSame('some-name', $envelope->last(TransportMessageIdStamp::class)?->getId());
        self::assertCount(1, $envelope->all(ConsumedByWorkerStamp::class));
    }

    private static function createContext(int $remainingTimeInMilliseconds = 300000, string $traceId = ''): Context
    {
        return new Context(
            'some-request-id',
            (int) (\microtime(true) * 1000) + $remainingTimeInMilliseconds,
            'some-function-arn',
            $traceId
        );
    }

    /**
     * @return array{batchItemFailures: list<array{itemIdentifier: string}>}
     */
    private static function createFailures(string ...$messageIds): array
    {
        return [
            'batchItemFailures' => \array_map(
                static fn(string $messageId): array => ['itemIdentifier' => $messageId],
                \array_values($messageIds)
            ),
        ];
    }

    private static function createRecord(
        string $name,
        string $queue = 'some-queue',
        ?string $messageGroupId = null,
    ): array {
        return [
            'attributes' => [
                'ApproximateReceiveCount' => '1',
                ...($messageGroupId === null ? [] : ['MessageGroupId' => $messageGroupId]),
            ],
            'body' => \json_encode(['name' => $name], \JSON_THROW_ON_ERROR),
            'eventSource' => 'aws:sqs',
            'eventSourceARN' => 'arn:aws:sqs:ap-southeast-2:123456789012:' . $queue,
            'messageAttributes' => [
                'type' => [
                    'dataType' => 'String',
                    'stringValue' => SomeMessage::class,
                ],
            ],
            'messageId' => $name,
            'receiptHandle' => 'receipt-handle-of-' . $name,
        ];
    }

    private static function getCustomTransportSqsHandler(): SqsHandler
    {
        /** @var \EonX\EasyServerless\Messenger\SqsHandler\SqsHandler $sqsHandler */
        $sqsHandler = self::getService('app.custom_transport_sqs_handler');

        return $sqsHandler;
    }

    /**
     * @return array<string, int>
     */
    private static function getVisibilityTimeouts(): array
    {
        $requests = self::getService(SqsResponseFactory::class)->getRequests();
        self::assertCount(1, $requests);

        return $requests[0]['visibilityTimeouts'];
    }

    private static function handleRecords(array $records, ?Context $context = null): ?array
    {
        /** @var \EonX\EasyServerless\Messenger\SqsHandler\SqsHandler $sqsHandler */
        $sqsHandler = self::getService('app.partial_batch_failure_sqs_handler');

        return $sqsHandler->handle(['Records' => $records], $context ?? self::createContext());
    }
}
