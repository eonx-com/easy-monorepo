<?php
declare(strict_types=1);

namespace EonX\EasyLock\Console\Listener;

use EonX\EasyLock\Common\Registry\AcquiredLockRegistry;
use Symfony\Component\Console\Event\ConsoleSignalEvent;

/**
 * Refreshes the acquired locks on the alarm signal that "messenger:consume --keepalive" uses to keep
 * the current message alive in the transport.
 */
final readonly class RefreshAcquiredLocksListener
{
    public function __construct(
        private AcquiredLockRegistry $acquiredLockRegistry,
    ) {
    }

    public function __invoke(ConsoleSignalEvent $event): void
    {
        if (\defined('SIGALRM') === false || $event->getHandlingSignal() !== \SIGALRM) {
            return;
        }

        $this->acquiredLockRegistry->refreshAll();
    }
}
