<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Common\Strategy;

use Bugsnag\Client;
use Bugsnag\Report;
use Bugsnag\Shutdown\ShutdownStrategyInterface;
use Throwable;
use WeakMap;
use WeakReference;

final class ShutdownStrategy implements ShutdownStrategyInterface
{
    /**
     * @var \WeakMap<\Bugsnag\Client, int>|null
     */
    private ?WeakMap $clients = null;

    private bool $isShuttingDown = false;

    /**
     * @var array<int, \Bugsnag\Client>
     */
    private array $pendingClients = [];

    public function registerShutdownStrategy(Client $client): void
    {
        if ($this->clients === null) {
            $this->clients = new WeakMap();
            \register_shutdown_function([$this, 'shutdown']);
        }

        if (isset($this->clients[$client])) {
            return;
        }

        $this->clients[$client] = 0;
        $this->pendingClients[\spl_object_id($client)] = $client;

        $reference = WeakReference::create($client);
        $client->registerMiddleware(function (Report $report, callable $next) use ($reference): void {
            try {
                $next($report);
            } finally {
                // A notification callback can run shutdown() before the SDK queues the report
                $client = $reference->get();
                if ($client !== null && isset($this->clients[$client])) {
                    ++$this->clients[$client];
                    $this->pendingClients[\spl_object_id($client)] = $client;
                }
            }
        });
    }

    public function shutdown(): void
    {
        if ($this->clients === null || $this->isShuttingDown) {
            return;
        }

        $this->isShuttingDown = true;
        $firstFailure = null;

        try {
            foreach ($this->clients as $client => $generation) {
                try {
                    $client->flush();
                    $client->clearBreadcrumbs();
                } catch (Throwable $throwable) {
                    $firstFailure ??= $throwable;

                    continue;
                }

                // A new report during cleanup needs the client until the next shutdown
                if ($this->clients[$client] === $generation) {
                    unset($this->pendingClients[\spl_object_id($client)]);
                }
            }
        } finally {
            $this->isShuttingDown = false;
        }

        if ($firstFailure !== null) {
            throw $firstFailure;
        }
    }
}
