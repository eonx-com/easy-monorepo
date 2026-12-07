<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Laravel\Warmers;

use EonX\EasyServerless\SnapStart\Warmer\SnapStartWarmerInterface;
use Illuminate\Contracts\Container\Container;
use Throwable;

/**
 * Closes the database connections opened during the initialization: every restored execution environment would share
 * them. It must run last.
 */
final readonly class DatabaseConnectionsWarmer implements SnapStartWarmerInterface
{
    public function __construct(
        private Container $container,
    ) {}

    public function warm(): void
    {
        // No connection is open when nothing created the database manager
        if ($this->container->resolved('db') === false) {
            return;
        }

        /** @var \Illuminate\Database\DatabaseManager $databaseManager */
        $databaseManager = $this->container->make('db');
        $failure = null;

        // Every connection is disconnected, even when disconnecting another one fails, e.g. a rollback callback of an
        // open transaction that throws
        foreach ($databaseManager->getConnections() as $name => $connection) {
            try {
                $databaseManager->disconnect($name);
            } catch (Throwable $throwable) {
                $failure ??= $throwable;

                // Since Laravel 13.17, disconnect() runs the rollback callbacks before it clears the PDO instances, so
                // a callback that throws leaves them open. They are cleared here, as disconnect() does
                $connection->setPdo(null);
                $connection->setReadPdo(null);

                // Laravel 13.17 added the direct PDO instance too
                if (\method_exists($connection, 'setDirectPdo')) {
                    $connection->setDirectPdo(null);
                }
            }
        }

        // Thrown once all the connections are disconnected, so the subscriber logs it
        if ($failure !== null) {
            throw $failure;
        }
    }
}
