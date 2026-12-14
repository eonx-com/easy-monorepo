<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Stub\Bugsnag;

use Bugsnag\Client;
use Bugsnag\Configuration;
use Bugsnag\Shutdown\ShutdownStrategyInterface;

/**
 * Static factory consuming the client configurators inside create(), like the EasyBugsnag client factory does.
 */
final class BugsnagClientFactoryStub
{
    private static int $createdClientsCount = 0;

    /**
     * @param iterable<\EonX\EasyLogging\Tests\Stub\Bugsnag\LoggerDependentClientConfiguratorStub> $configurators
     */
    public static function create(iterable $configurators): Client
    {
        self::$createdClientsCount++;

        // No flush on shutdown: the reports queued by the tests must not be sent to Bugsnag
        $client = new Client(
            new Configuration('some-api-key'),
            shutdownStrategy: new class implements ShutdownStrategyInterface {
                public function registerShutdownStrategy(Client $client): void {}
            }
        );

        foreach ($configurators as $configurator) {
            $configurator->configure($client);
        }

        return $client;
    }

    public static function getCreatedClientsCount(): int
    {
        return self::$createdClientsCount;
    }

    public static function reset(): void
    {
        self::$createdClientsCount = 0;
    }
}
