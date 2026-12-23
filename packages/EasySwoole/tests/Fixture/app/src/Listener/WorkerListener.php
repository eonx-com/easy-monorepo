<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Fixture\App\Listener;

use EonX\EasySwoole\Common\Event\WorkerStartEvent;
use EonX\EasySwoole\Common\Event\WorkerStopEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class WorkerListener
{
    #[AsEventListener]
    public function onWorkerStart(WorkerStartEvent $event): void
    {
        echo \sprintf(
            'Worker %d of the server on port %d is started' . \PHP_EOL,
            $event->getWorkerId(),
            $event->getServer()
                ->port
        );
    }

    #[AsEventListener]
    public function onWorkerStop(WorkerStopEvent $event): void
    {
        echo \sprintf(
            'Worker %d of the server on port %d is stopped' . \PHP_EOL,
            $event->getWorkerId(),
            $event->getServer()
                ->port
        );

        // On reload, OpenSwoole stops the custom processes after the workers. The delay lets them finish before that
        \usleep((int) \getenv('WORKER_STOP_DELAY'));
    }
}
