<?php
declare(strict_types=1);

namespace EonX\EasyLock\Messenger\Stamp;

use Symfony\Component\Messenger\Stamp\StampInterface;

/**
 * Added by ProcessWithLockMiddleware to a message that is sent for retry because its lock was already acquired.
 * It holds the number of lock contention retries, which is separate from the RedeliveryStamp retry count.
 */
final readonly class LockContentionRetryStamp implements StampInterface
{
    public function __construct(
        private int $retryCount,
    ) {
    }

    public function getRetryCount(): int
    {
        return $this->retryCount;
    }
}
