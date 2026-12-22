<?php
declare(strict_types=1);

namespace EonX\EasyLock\Common\Locker;

use Closure;
use Doctrine\DBAL\Driver\PDO\Exception as PdoException;
use EonX\EasyAsync\Common\Exception\ShouldKillWorkerExceptionInterface;
use EonX\EasyLock\Common\Exception\LockAcquiringException;
use EonX\EasyLock\Common\Exception\ShouldRetryException;
use EonX\EasyLock\Common\ValueObject\LockData;
use Symfony\Component\Lock\Exception\LockAcquiringException as BaseLockAcquiringException;
use Symfony\Component\Lock\Exception\LockExpiredException;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\LockInterface;

final readonly class Locker implements LockerInterface
{
    private const int MAX_KEY_EXPIRATIONS = 10;

    private const float MIN_TTL_SECONDS = 1.0;

    public function __construct(
        private LockFactory $lockFactory,
    ) {}

    public function createLock(string $resource, ?float $ttl = null): LockInterface
    {
        return $this->lockFactory
            ->createLock($resource, $ttl ?? LockData::DEFAULT_TTL);
    }

    public function processWithLock(LockData $lockData, Closure $func): mixed
    {
        try {
            $lock = $this->acquireLock($lockData);
        } catch (BaseLockAcquiringException $exception) {
            $previous = $exception->getPrevious();
            $easyAsyncInstalled = \interface_exists(ShouldKillWorkerExceptionInterface::class);
            $pdoExceptionExists = \class_exists(PdoException::class);

            // If eonx-com/easy-async installed, and previous is because SQL connection not ok, kill worker
            if ($easyAsyncInstalled
                && $pdoExceptionExists
                && $previous instanceof PdoException
                && $previous->getCode() === 0) {
                throw new LockAcquiringException($exception->getMessage(), $exception->getCode(), $previous);
            }

            throw $exception;
        }

        if ($lock === null) {
            // Throw exception to indicate we want ot retry
            if ($lockData->shouldRetry()) {
                throw new ShouldRetryException(\sprintf('Should retry "%s"', $lockData->getResource()));
            }

            return null;
        }

        try {
            return $func();
        } finally {
            $lock->release();
        }
    }

    private function acquireLock(LockData $lockData): ?LockInterface
    {
        $lock = $this->createLock($lockData->getResource(), $this->resolveTtl($lockData));
        $keyExpirationCount = 0;

        while (true) {
            try {
                if ($lock->acquire($lockData->isBlocking()) === false) {
                    return null;
                }

                break;
            } catch (BaseLockAcquiringException $exception) {
                if ($lockData->isBlocking()
                    && $exception->getPrevious() instanceof LockExpiredException
                    && $keyExpirationCount < self::MAX_KEY_EXPIRATIONS) {
                    ++$keyExpirationCount;

                    continue;
                }

                throw $exception;
            }
        }

        if ($lockData->isBlocking() && $lockData->getDeadline() !== null) {
            $lock->refresh($this->resolveTtl($lockData));
        }

        return $lock;
    }

    private function resolveTtl(LockData $lockData): float
    {
        $ttl = $lockData->getTtl() ?? LockData::DEFAULT_TTL;

        if ($lockData->getDeadline() === null) {
            return $ttl;
        }

        return \max(self::MIN_TTL_SECONDS, \min($ttl, $lockData->getDeadline() - \microtime(true)));
    }
}
