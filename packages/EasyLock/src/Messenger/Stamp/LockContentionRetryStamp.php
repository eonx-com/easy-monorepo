<?php
declare(strict_types=1);

namespace EonX\EasyLock\Messenger\Stamp;

use Symfony\Component\Messenger\Stamp\StampInterface;

/**
 * Added by ProcessWithLockMiddleware to a message that is sent for retry because its lock was already acquired.
 * It holds the number of lock contention retries, which is separate from the RedeliveryStamp retry count.
 * It also holds the RedeliveryStamp retry count the message had at that time: when this count changes, the transport
 * retried the message after a real error, and the number of lock contention retries starts again.
 */
final readonly class LockContentionRetryStamp implements StampInterface
{
    public function __construct(
        private int $retryCount,
        private int $redeliveryCount = 0,
    ) {
    }

    public function getRedeliveryCount(): int
    {
        return $this->redeliveryCount;
    }

    public function getRetryCount(): int
    {
        return $this->retryCount;
    }
}
