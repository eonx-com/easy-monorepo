<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Stub\Factory;

use Bugsnag\Client;
use Bugsnag\Configuration;
use Bugsnag\Shutdown\ShutdownStrategyInterface;

final class BugsnagClientFactoryStub
{
    private static int $createdClientsCount = 0;

    /**
     * @param iterable<\EonX\EasyLogging\Tests\Stub\Configurator\LoggerDependentClientConfiguratorStub> $configurators
     */
    public static function create(iterable $configurators): Client
    {
        self::$createdClientsCount++;
        $client = self::createWithoutShutdown();

        // Here, as in EasyBugsnag: with a setter the container avoids the second client and the test cannot catch it
        foreach ($configurators as $configurator) {
            $configurator->configure($client);
        }

        return $client;
    }

    public static function createWithoutShutdown(): Client
    {
        return new Client(
            new Configuration('some-api-key'),
            shutdownStrategy: new class() implements ShutdownStrategyInterface {
                public function registerShutdownStrategy(Client $client): void
                {
                }
            }
        );
    }

    /**
     * @phpstan-impure
     */
    public static function getCreatedClientsCount(): int
    {
        return self::$createdClientsCount;
    }

    public static function reset(): void
    {
        self::$createdClientsCount = 0;
    }
}
