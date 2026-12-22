<?php
declare(strict_types=1);

namespace EonX\EasyServerless\EasyLock\Locker;

use Closure;
use EonX\EasyLock\Common\Locker\LockerInterface;
use EonX\EasyLock\Common\ValueObject\LockData;
use EonX\EasyServerless\Aws\Helper\LambdaContextHelper;
use Symfony\Component\Lock\LockInterface;

/**
 * Limits the TTL of the locks acquired by processWithLock() to the remaining time of the Lambda invocation,
 * so a lock is not kept after the invocation stops without releasing it (timeout, out of memory).
 */
final readonly class LambdaDeadlineLocker implements LockerInterface
{
    private const float MIN_TTL_SECONDS = 1.0;

    public function __construct(
        private LockerInterface $decorated,
        private int $ttlMarginSeconds = 5,
    ) {}

    public function createLock(string $resource, ?float $ttl = null): LockInterface
    {
        // A lock created directly by the application can be intended to stay after the invocation
        return $this->decorated->createLock($resource, $ttl);
    }

    public function processWithLock(LockData $lockData, Closure $func): mixed
    {
        $deadline = LambdaContextHelper::getDeadlineInMilliseconds();

        if ($deadline === null) {
            return $this->decorated->processWithLock($lockData, $func);
        }

        $remainingSeconds = ($deadline - \microtime(true) * 1000) / 1000;
        $ttl = \max(
            self::MIN_TTL_SECONDS,
            \min($lockData->getTtl() ?? LockData::DEFAULT_TTL, $remainingSeconds + $this->ttlMarginSeconds)
        );

        // LockData::update() changes the object, and a message can return the same object for each attempt
        $limitedLockData = new LockData($lockData->getResource(), $ttl, $lockData->shouldRetry());

        return $this->decorated->processWithLock($limitedLockData, $func);
    }
}
