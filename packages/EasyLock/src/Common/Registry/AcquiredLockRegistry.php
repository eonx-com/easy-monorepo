<?php
declare(strict_types=1);

namespace EonX\EasyLock\Common\Registry;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use SplObjectStorage;
use Symfony\Component\Lock\LockInterface;
use Throwable;

/**
 * Holds the locks that Locker acquired and has not released yet, so they can be refreshed while the work runs.
 */
final class AcquiredLockRegistry
{
    /**
     * @var \SplObjectStorage<\Symfony\Component\Lock\LockInterface, string>
     */
    private SplObjectStorage $locks;

    public function __construct(
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {
        $this->locks = new SplObjectStorage();
    }

    public function add(LockInterface $lock, string $resource): void
    {
        $this->locks[$lock] = $resource;
    }

    /**
     * Never throws: it is called from a signal handler, where an exception would surface at any point of the program.
     */
    public function refreshAll(): void
    {
        foreach ($this->locks as $lock) {
            $resource = $this->locks[$lock];

            try {
                $lock->refresh();
            } catch (Throwable $throwable) {
                $this->logRefreshFailure($resource, $throwable);
            }
        }
    }

    public function remove(LockInterface $lock): void
    {
        unset($this->locks[$lock]);
    }

    private function logRefreshFailure(string $resource, Throwable $throwable): void
    {
        try {
            $this->logger->warning(
                'Failed to refresh the lock "{resource}": {error}. The work continues, but the lock can be lost.',
                [
                    'error' => $throwable->getMessage(),
                    'exception' => $throwable,
                    'resource' => $resource,
                ]
            );
        } catch (Throwable) {
            // A logger that fails must not stop the refresh of the other locks
        }
    }
}
