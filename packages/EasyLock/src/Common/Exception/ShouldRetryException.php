<?php
declare(strict_types=1);

namespace EonX\EasyLock\Common\Exception;

use EonX\EasyLock\Common\ValueObject\LockData;
use RuntimeException;

final class ShouldRetryException extends RuntimeException implements EasyLockExceptionInterface
{
    private ?LockData $lockData = null;

    public static function forLockData(LockData $lockData): self
    {
        $exception = new self(\sprintf('Should retry "%s"', $lockData->getResource()));
        $exception->lockData = $lockData;

        return $exception;
    }

    public function getLockData(): ?LockData
    {
        return $this->lockData;
    }
}
