<?php
declare(strict_types=1);

namespace EonX\EasyLock\Common\Locker;

use Closure;
use Doctrine\DBAL\Driver\PDO\Exception as PdoException;
use EonX\EasyAsync\Common\Exception\ShouldKillWorkerExceptionInterface;
use EonX\EasyLock\Common\Exception\LockAcquiringException;
use EonX\EasyLock\Common\Exception\ShouldRetryException;
use EonX\EasyLock\Common\Registry\AcquiredLockRegistry;
use EonX\EasyLock\Common\ValueObject\LockData;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Lock\Exception\LockAcquiringException as BaseLockAcquiringException;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\LockInterface;
use Symfony\Component\Lock\PersistingStoreInterface;

final class Locker implements LockerInterface
{
    public function __construct(
        private readonly PersistingStoreInterface $store,
        private readonly LoggerInterface $logger = new NullLogger(),
        private ?LockFactory $lockFactory = null,
        private readonly ?AcquiredLockRegistry $acquiredLockRegistry = null,
    ) {
    }

    public function createLock(string $resource, ?float $ttl = null): LockInterface
    {
        return $this->getFactory()
            ->createLock($resource, $ttl ?? LockData::DEFAULT_TTL);
    }

    public function processWithLock(LockData $lockData, Closure $func): mixed
    {
        $lock = $this->createLock($lockData->getResource(), $lockData->getTtl());

        try {
            $lockAcquired = $lock->acquire();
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

        if ($lockAcquired === false) {
            // Throw exception to indicate we want ot retry
            if ($lockData->shouldRetry()) {
                throw ShouldRetryException::forLockData($lockData);
            }

            return null;
        }

        $this->acquiredLockRegistry?->add($lock, $lockData->getResource());

        try {
            return $func();
        } finally {
            $this->acquiredLockRegistry?->remove($lock);
            $lock->release();
        }
    }

    // @todo in 7.0 make $lockFactory constructor argument required and remove this fallback
    private function getFactory(): LockFactory
    {
        if ($this->lockFactory !== null) {
            return $this->lockFactory;
        }

        $this->lockFactory = new LockFactory($this->store);
        $this->lockFactory->setLogger($this->logger);

        return $this->lockFactory;
    }
}
