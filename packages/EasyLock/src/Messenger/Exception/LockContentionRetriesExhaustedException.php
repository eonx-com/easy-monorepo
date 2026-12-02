<?php
declare(strict_types=1);

namespace EonX\EasyLock\Messenger\Exception;

use EonX\EasyLock\Common\Exception\EasyLockExceptionInterface;
use RuntimeException;
use Symfony\Component\Messenger\Exception\UnrecoverableExceptionInterface;

/**
 * Thrown by ProcessWithLockMiddleware when a message used all its lock contention retries.
 * It is unrecoverable, so the message is not retried and goes to the failure transport, if there is one.
 */
final class LockContentionRetriesExhaustedException extends RuntimeException implements
    EasyLockExceptionInterface,
    UnrecoverableExceptionInterface
{
    // No body needed
}
