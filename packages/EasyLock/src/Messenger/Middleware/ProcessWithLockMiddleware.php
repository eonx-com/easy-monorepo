<?php
declare(strict_types=1);

namespace EonX\EasyLock\Messenger\Middleware;

use EonX\EasyLock\Common\Exception\ShouldRetryException;
use EonX\EasyLock\Common\Locker\ProcessWithLockTrait;
use EonX\EasyLock\Common\ValueObject\LockData;
use EonX\EasyLock\Common\ValueObject\WithLockDataInterface;
use EonX\EasyLock\Messenger\Exception\LockContentionRetriesExhaustedException;
use EonX\EasyLock\Messenger\Stamp\LockContentionRetryStamp;
use EonX\EasyLock\Messenger\Stamp\LockNotAcquiredStamp;
use EonX\EasyLock\Messenger\Stamp\WithLockDataStamp;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Psr\Log\NullLogger;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Retry\RetryStrategyInterface;
use Symfony\Component\Messenger\Stamp\ConsumedByWorkerStamp;
use Symfony\Component\Messenger\Stamp\DelayStamp;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;
use Symfony\Component\Messenger\Stamp\SentToFailureTransportStamp;
use Symfony\Component\Messenger\Stamp\TransportMessageIdStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
use Symfony\Component\Scheduler\Messenger\SchedulerTransport;

final class ProcessWithLockMiddleware implements MiddlewareInterface
{
    use ProcessWithLockTrait;

    /**
     * The lock contention retries are off when $lockContentionRetryStrategy is null. The strategy gives the retry
     * limit and the delays. $senderLocator has the transports by name, to send a message for retry. A message with
     * one of the $lockContentionRetryExcludedStamps stamp classes is not sent for a lock contention retry.
     * When $lockContentionRetryTransports is not empty, only messages of these transports are sent for retry.
     *
     * @param string[] $lockContentionRetryExcludedStamps
     * @param string[] $lockContentionRetryTransports
     */
    public function __construct(
        private readonly LoggerInterface $logger = new NullLogger(),
        private readonly string $lockNotAcquiredLogLevel = LogLevel::WARNING,
        private readonly ?ContainerInterface $senderLocator = null,
        private readonly ?RetryStrategyInterface $lockContentionRetryStrategy = null,
        private readonly array $lockContentionRetryExcludedStamps = [],
        private readonly array $lockContentionRetryTransports = [],
    ) {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        // Skip if not consumed by worker
        if ($envelope->last(ConsumedByWorkerStamp::class) === null) {
            return $stack->next()
                ->handle($envelope, $stack);
        }

        try {
            return $this->handleWithLock($envelope, $stack);
        } catch (ShouldRetryException | HandlerFailedException $throwable) {
            return $this->retryLockContention($envelope, $throwable);
        }
    }

    private function getLockContentionLockData(ShouldRetryException|HandlerFailedException $throwable): ?LockData
    {
        if ($throwable instanceof ShouldRetryException) {
            return $throwable->getLockData();
        }

        $lockData = null;

        // Recursive: a handler can dispatch another message, its failure is then wrapped two times
        foreach ($throwable->getWrappedExceptions(recursive: true) as $wrappedException) {
            // If one of the handlers failed for another reason, it is a real error
            if (($wrappedException instanceof ShouldRetryException) === false) {
                return null;
            }

            $lockData ??= $wrappedException->getLockData();
        }

        return $lockData;
    }

    private function getLockData(Envelope $envelope): ?WithLockDataInterface
    {
        $message = $envelope->getMessage();

        if ($message instanceof WithLockDataInterface) {
            return $message;
        }

        return $envelope->last(WithLockDataStamp::class);
    }

    private function getLogContext(Envelope $envelope, string $resource, float $ttl): array
    {
        return [
            'class' => $envelope->getMessage()::class,
            'message_id' => $envelope->last(TransportMessageIdStamp::class)?->getId(),
            'resource' => $resource,
            'transport' => $envelope->last(ReceivedStamp::class)?->getTransportName(),
            'ttl' => $ttl,
        ];
    }

    private function getSender(Envelope $envelope): ?SenderInterface
    {
        // A message retried from the failure transport must not be sent to the failure transport again
        if ($envelope->last(SentToFailureTransportStamp::class) !== null) {
            return null;
        }

        $transportName = $envelope->last(ReceivedStamp::class)?->getTransportName();

        if ($transportName === null || $this->senderLocator?->has($transportName) !== true) {
            return null;
        }

        if (\count($this->lockContentionRetryTransports) > 0
            && \in_array($transportName, $this->lockContentionRetryTransports, true) === false) {
            return null;
        }

        $sender = $this->senderLocator->get($transportName);

        // The scheduler transport of symfony/scheduler is a sender, but it cannot send messages: send() always throws
        if ($sender instanceof SchedulerTransport) {
            return null;
        }

        return $sender instanceof SenderInterface ? $sender : null;
    }

    private function handleWithLock(Envelope $envelope, StackInterface $stack): Envelope
    {
        $withLockData = $this->getLockData($envelope);

        if ($withLockData === null) {
            return $stack->next()
                ->handle($envelope, $stack);
        }

        $lockData = $withLockData->getLockData();

        $newEnvelope = $this->locker->processWithLock($lockData, static fn (): Envelope => $stack->next()
            ->handle($envelope, $stack));

        // The closure always returns an envelope, so null means the lock was not acquired
        if ($newEnvelope === null) {
            $ttl = $lockData->getTtl() ?? LockData::DEFAULT_TTL;

            $this->logger->log(
                $this->lockNotAcquiredLogLevel,
                'Message {class} was not handled because the lock "{resource}" is already acquired.'
                . ' The message is removed from the transport.',
                $this->getLogContext($envelope, $lockData->getResource(), $ttl)
            );

            return $envelope->with(new LockNotAcquiredStamp($lockData->getResource(), $ttl));
        }

        return $newEnvelope;
    }

    /**
     * Sends the message back to its transport with a delay, without using the retries for real errors.
     * Throws the given throwable when the lock contention retry does not apply.
     */
    private function retryLockContention(
        Envelope $envelope,
        ShouldRetryException|HandlerFailedException $throwable,
    ): Envelope {
        if ($this->lockContentionRetryStrategy === null) {
            throw $throwable;
        }

        $lockData = $this->getLockContentionLockData($throwable);

        if ($lockData === null) {
            throw $throwable;
        }

        // The envelope of the exception has the stamps of the handlers that already handled the message
        if ($throwable instanceof HandlerFailedException) {
            $envelope = $throwable->getEnvelope();
        }

        // For example eonx-com/easy-batch excludes its batch items: it fails an item returned without being handled
        foreach ($this->lockContentionRetryExcludedStamps as $excludedStamp) {
            if (isset($envelope->all()[$excludedStamp])) {
                throw $throwable;
            }
        }

        $sender = $this->getSender($envelope);

        if ($sender === null) {
            throw $throwable;
        }

        $redeliveryCount = RedeliveryStamp::getRetryCountFromEnvelope($envelope);
        $retryStamp = $envelope->last(LockContentionRetryStamp::class);
        // A different redelivery count means that the transport retried the message after a real error:
        // the message did not only wait for the lock, so its lock contention retries start again
        $retryCount = $retryStamp !== null && $retryStamp->getRedeliveryCount() === $redeliveryCount
            ? $retryStamp->getRetryCount()
            : 0;
        // The retry strategy reads the retry count from RedeliveryStamp, so give it the lock contention retry count
        $strategyEnvelope = $envelope
            ->withoutAll(RedeliveryStamp::class)
            ->with(new RedeliveryStamp($retryCount));

        if ($this->lockContentionRetryStrategy->isRetryable($strategyEnvelope, $throwable) === false) {
            $exhaustedException = new LockContentionRetriesExhaustedException(
                \sprintf(
                    'The lock "%s" is still acquired after %d lock contention retries.',
                    $lockData->getResource(),
                    $retryCount
                ),
                0,
                $throwable
            );

            // Keep the envelope, so the handlers that already handled the message are not called again
            throw $throwable instanceof HandlerFailedException
                ? new HandlerFailedException($envelope, [$exhaustedException])
                : $exhaustedException;
        }

        $delay = $this->lockContentionRetryStrategy->getWaitingTime($strategyEnvelope, $throwable);
        ++$retryCount;

        $sender->send(
            $envelope
                ->withoutAll(DelayStamp::class)
                ->withoutAll(LockContentionRetryStamp::class)
                ->with(new DelayStamp($delay), new LockContentionRetryStamp($retryCount, $redeliveryCount))
        );

        $ttl = $lockData->getTtl() ?? LockData::DEFAULT_TTL;

        $this->logger->log(
            $this->lockNotAcquiredLogLevel,
            'Message {class} was not handled because the lock "{resource}" is already acquired.'
            . ' The message is sent for lock contention retry #{retry_count} with a delay of {delay} ms.',
            $this->getLogContext($envelope, $lockData->getResource(), $ttl) + [
                'delay' => $delay,
                'retry_count' => $retryCount,
            ]
        );

        return $envelope->with(new LockNotAcquiredStamp($lockData->getResource(), $ttl));
    }
}
