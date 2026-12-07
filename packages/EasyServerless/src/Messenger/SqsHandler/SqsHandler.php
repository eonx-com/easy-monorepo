<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Messenger\SqsHandler;

use AsyncAws\Sqs\SqsClient;
use Bref\Context\Context;
use Bref\Event\Sqs\SqsRecord;
use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyEventDispatcher\Dispatcher\EventDispatcherInterface;
use EonX\EasyLock\Messenger\Stamp\LockNotAcquiredStamp;
use EonX\EasyServerless\Datadog\Tracer\EnvelopeTracer;
use EonX\EasyServerless\Event\ServerlessWorkerMessageFailedEvent;
use EonX\EasyServerless\Messenger\Event\EnvelopeDispatchedEvent;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Bridge\AmazonSqs\Transport\AmazonSqsReceivedStamp;
use Symfony\Component\Messenger\Bridge\AmazonSqs\Transport\AmazonSqsXrayTraceHeaderStamp;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageHandledEvent;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;
use Symfony\Component\Messenger\Exception\EnvelopeAwareExceptionInterface;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Exception\RecoverableExceptionInterface;
use Symfony\Component\Messenger\Exception\UnrecoverableExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Retry\RetryStrategyInterface;
use Symfony\Component\Messenger\Stamp\ConsumedByWorkerStamp;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;
use Symfony\Component\Messenger\Stamp\TransportMessageIdStamp;
use Symfony\Component\Messenger\Transport\Serialization\SerializerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface as SymfonyEventDispatcherInterface;
use Throwable;

final class SqsHandler extends AbstractSqsHandler
{
    private const string RETRY_STOP_REASON_RETRY_STRATEGY = 'retry_strategy';

    private const string SYMFONY_HEADERS_ATTRIBUTE_NAME = 'X-Symfony-Messenger';

    public function __construct(
        private readonly MessageBusInterface $bus,
        private readonly SerializerInterface $serializer,
        #[Autowire(service: 'messenger.retry_strategy_locator')]
        private readonly ContainerInterface $retryStrategyLocator,
        private readonly SqsClient $sqsClient,
        protected ?LoggerInterface $logger = null,
        private readonly ?ErrorHandlerInterface $errorHandler = null,
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
        private readonly string $transportName = 'async',
        int $appMaxRetries = 4,
        bool $partialBatchFailure = false,
        int $timeoutThresholdMilliseconds = 1000,
        iterable $stateCheckers = [],
        private readonly ?SymfonyEventDispatcherInterface $symfonyEventDispatcher = null,
        private readonly ?EnvelopeTracer $envelopeTracer = null,
    ) {
        parent::__construct($appMaxRetries, $partialBatchFailure, $timeoutThresholdMilliseconds, $stateCheckers);
    }

    protected function getSqsClient(): SqsClient
    {
        return $this->sqsClient;
    }

    /**
     * @throws \Throwable
     */
    protected function handleSqsRecords(SqsRecord $sqsRecord, Context $context): void
    {
        try {
            $envelope = $this->serializer->decode([
                'body' => $sqsRecord->getBody(),
                'headers' => $this->resolveHeaders($sqsRecord),
            ]);
        } catch (Throwable $throwable) {
            $this->errorHandler?->report($throwable);
            $this->logger?->error('Error while decoding message into Envelope', [
                'error' => $throwable->getMessage(),
            ]);

            // The rest of the logic relies on having a valid Envelope, even during error handling,
            // so we skip processing this record further, and will not schedule it for retry as it is
            // most likely the application will not be able to decode the message ever
            return;
        }

        // The number of retries comes only from SQS, a RedeliveryStamp serialized in the message is not relevant
        $envelope = $envelope->withoutAll(RedeliveryStamp::class);

        $span = null;

        try {
            $stamps = [
                new AmazonSqsReceivedStamp($sqsRecord->getMessageId()),
                new ConsumedByWorkerStamp(),
                new ReceivedStamp($this->transportName),
                new TransportMessageIdStamp($sqsRecord->getMessageId()),
            ];

            // RedeliveryStamp holds the number of retries already done, while ApproximateReceiveCount
            // includes the first attempt
            if ($sqsRecord->getApproximateReceiveCount() > 1) {
                $stamps[] = new RedeliveryStamp($sqsRecord->getApproximateReceiveCount() - 1);
            }

            if ($context->getTraceId() !== '') {
                $stamps[] = new AmazonSqsXrayTraceHeaderStamp($context->getTraceId());
            }

            // Replacing the envelope with the containing the new stamps allows the retry strategy to work properly
            $envelope = $envelope->with(...$stamps);

            // Each record gets its own trace, connected to the trace that sent the message. It starts once the
            // envelope has the stamps of the record, as its tags come from them
            $span = $this->envelopeTracer?->startSpan($envelope, $this->transportName);

            $event = new WorkerMessageReceivedEvent($envelope, $this->transportName);
            $this->dispatchEvent($event);
            $envelope = $event->getEnvelope();

            if ($event->shouldHandle() === false) {
                return;
            }

            $envelope = $this->bus->dispatch($envelope);

            $this->logMessageHandled($envelope);

            $this->dispatchWorkerMessageHandledEvent($envelope);
        } catch (Throwable $throwable) {
            $retryStrategy = $this->getRetryStrategyForTransport($this->transportName);
            $isThrowableExplicitlyUnrecoverable = $this->isThrowableExplicitlyUnRecoverable($throwable);

            $isRetryableByRetryStrategy = $isThrowableExplicitlyUnrecoverable === false
                && $retryStrategy !== null
                && $retryStrategy->isRetryable($envelope, $throwable);

            $hasReachedAppMaxRetries = $sqsRecord->getApproximateReceiveCount() >= $this->appMaxRetries;

            // The application allows at most appMaxRetries attempts, the retry strategy can stop retrying earlier.
            // When both stop retrying at the same attempt, the retry strategy is reported
            $retryStopReason = match (true) {
                $isThrowableExplicitlyUnrecoverable => self::RETRY_STOP_REASON_UNRECOVERABLE,
                $isRetryableByRetryStrategy === false => self::RETRY_STOP_REASON_RETRY_STRATEGY,
                $hasReachedAppMaxRetries => self::RETRY_STOP_REASON_APP_MAX_RETRIES,
                default => null,
            };
            $shouldRetry = $retryStopReason === null;

            // As explained in parent::shouldSkipRecord(), when the application will not retry a message on its last
            // attempt we must still requeue it so it can end up in the DLQ if configured, except when the application
            // is explicitly preventing retries using an Unrecoverable throwable.
            // When the retry strategy stops earlier, the record is acknowledged: SQS only counts receives, so the next
            // receive could not tell this message from one that was never executed (e.g. skipped by the handler)
            $shouldRequeue = $shouldRetry === false
                && $isThrowableExplicitlyUnrecoverable === false
                && $hasReachedAppMaxRetries;

            if ($shouldRetry === false) {
                $this->logger?->error(
                    \sprintf(
                        'SQS Record failed to process but will not be retried%s',
                        $isThrowableExplicitlyUnrecoverable ? ' - explicitly marked as unrecoverable' : ''
                    ),
                    [
                        'app_max_retries' => $this->appMaxRetries,
                        'attempt' => $sqsRecord->getApproximateReceiveCount(),
                        'message_id' => $sqsRecord->getMessageId(),
                        'retry_stop_reason' => $retryStopReason,
                    ]
                );
            }

            $this->dispatchWorkerMessageFailedEvent($envelope, $throwable, $shouldRetry);

            // SQS built-in retry mechanism uses the list of failed messages returned by the Lambda function,
            // this is why we mark the record as failed only if we want it to be retried or requeued by SQS.
            // Failure reports should be handled by the application itself (e.g. logging, error tracking, etc.)
            if ($shouldRetry || $shouldRequeue) {
                // As identified during experimenting, this is not ideal as by default Lambda gets a batch of records
                // and if one fails, all are retried creating side effects of reprocessing successful ones.
                // It is highly recommended to enable partial batch failure, but still support not having it enabled
                if ($this->partialBatchFailure === false) {
                    throw $this->resolveOriginalThrowable($throwable);
                }

                if ($shouldRequeue) {
                    $this->scheduleForRetry($sqsRecord);

                    return;
                }

                // We want to add a delay only if we are actually retrying the message
                // We consider a message as failed only if we are not triggering this logic because of a requeue
                $this->scheduleForRetry(
                    sqsRecord: $sqsRecord,
                    retryDelaySeconds: $this->resolveRetryDelay($throwable, $envelope, $retryStrategy),
                    forFailure: true
                );
            }
        } finally {
            try {
                $this->dispatchEvent(new EnvelopeDispatchedEvent());
            } finally {
                $this->envelopeTracer?->finishSpan($span);
            }
        }
    }

    private function dispatchEvent(object $event): void
    {
        if ($this->eventDispatcher !== null) {
            $this->eventDispatcher->dispatch($event);

            return;
        }

        $this->symfonyEventDispatcher?->dispatch($event);
    }

    private function dispatchWorkerMessageFailedEvent(Envelope $envelope, Throwable $throwable, bool $willRetry): void
    {
        if ($throwable instanceof EnvelopeAwareExceptionInterface && $throwable->getEnvelope() !== null) {
            $envelope = $throwable->getEnvelope();
        }

        $failedEvent = new ServerlessWorkerMessageFailedEvent($envelope, $this->transportName, $throwable);

        if ($willRetry) {
            $failedEvent->setForRetry();
        }

        $this->dispatchEvent($failedEvent);
    }

    private function dispatchWorkerMessageHandledEvent(Envelope $envelope): void
    {
        $handledEvent = new WorkerMessageHandledEvent($envelope, $this->transportName);
        $this->dispatchEvent($handledEvent);
    }

    /**
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    private function getRetryStrategyForTransport(string $alias): ?RetryStrategyInterface
    {
        if ($this->retryStrategyLocator->has($alias)) {
            $retryStrategy = $this->retryStrategyLocator->get($alias);

            return $retryStrategy instanceof RetryStrategyInterface ? $retryStrategy : null;
        }

        return null;
    }

    private function isThrowableExplicitlyUnRecoverable(Throwable $throwable): bool
    {
        if ($throwable instanceof RecoverableExceptionInterface) {
            return false;
        }

        // If one or more nested Exceptions is an instance of RecoverableExceptionInterface we should retry
        // If ALL nested Exceptions are an instance of UnrecoverableExceptionInterface we should not retry
        if ($throwable instanceof HandlerFailedException) {
            $shouldNotRetry = true;

            foreach ($throwable->getWrappedExceptions() as $nestedException) {
                if ($nestedException instanceof RecoverableExceptionInterface) {
                    return false;
                }

                if ($nestedException instanceof UnrecoverableExceptionInterface === false) {
                    $shouldNotRetry = false;

                    break;
                }
            }

            if ($shouldNotRetry) {
                return true;
            }
        }

        if ($throwable instanceof UnrecoverableExceptionInterface) {
            return true;
        }

        return false;
    }

    private function logMessageHandled(Envelope $envelope): void
    {
        $context = [
            'class' => $envelope->getMessage()::class,
            'message_id' => $envelope->last(TransportMessageIdStamp::class)?->getId(),
            'transport' => $this->transportName,
        ];

        // The stamp class is only referenced by name, so EasyLock stays optional
        $lockNotAcquiredStamp = $envelope->last(LockNotAcquiredStamp::class);

        if ($lockNotAcquiredStamp === null) {
            $this->logger?->info('{class} was handled successfully.', $context);

            return;
        }

        // Info level, as EasyLock already logs a warning for the same event
        $this->logger?->info(
            '{class} was not handled because its lock "{resource}" is already acquired, it is removed from the queue.',
            [
                ...$context,
                'requested_ttl' => $lockNotAcquiredStamp->getTtl(),
                'resource' => $lockNotAcquiredStamp->getResource(),
            ]
        );
    }

    private function resolveHeaders(SqsRecord $record): array
    {
        $headers = [];
        $attributes = $record->getMessageAttributes();

        if (($attributes[self::SYMFONY_HEADERS_ATTRIBUTE_NAME]['dataType'] ?? null) === 'String') {
            /** @var array $headers */
            $headers = \json_decode($attributes[self::SYMFONY_HEADERS_ATTRIBUTE_NAME]['stringValue'] ?? '{}', true);

            unset($attributes[self::SYMFONY_HEADERS_ATTRIBUTE_NAME]);
        }

        foreach ($attributes as $name => $attribute) {
            if (($attribute['dataType'] ?? null) === 'String') {
                $headers[$name] = $attribute['stringValue'] ?? '';
            }
        }

        return $headers;
    }

    private function resolveOriginalThrowable(Throwable $throwable): Throwable
    {
        while ($throwable instanceof HandlerFailedException) {
            $throwable = $throwable->getPrevious() ?? $throwable;
        }

        return $throwable;
    }

    private function resolveRetryDelay(
        Throwable $throwable,
        Envelope $envelope,
        ?RetryStrategyInterface $retryStrategy,
    ): int {
        $delayInMilliseconds = null;

        if ($throwable instanceof RecoverableExceptionInterface) {
            $delayInMilliseconds = $throwable->getRetryDelay();
        }

        if ($throwable instanceof HandlerFailedException) {
            foreach ($throwable->getWrappedExceptions() as $nestedException) {
                if (
                    $nestedException instanceof RecoverableExceptionInterface === false
                    || 0 > $retryDelay = $nestedException->getRetryDelay() ?? -1
                ) {
                    continue;
                }

                if ($retryDelay < ($delayInMilliseconds ?? \PHP_INT_MAX)) {
                    $delayInMilliseconds = $retryDelay;
                }
            }
        }

        $delayInMilliseconds ??= $retryStrategy?->getWaitingTime($envelope, $throwable) ?? 0;
        $delay = (int) \ceil($delayInMilliseconds / 1000);

        // Ensure a minimum delay to ensure the Lambda function has time to complete before the message
        // becomes visible again, and prevent to exceed SQS limit
        return \min(\max($delay, self::DEFAULT_RETRY_DELAY_SECONDS), self::MAX_RETRY_DELAY_SECONDS);
    }
}
