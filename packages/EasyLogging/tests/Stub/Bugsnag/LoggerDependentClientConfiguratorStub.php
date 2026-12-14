<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Stub\Bugsnag;

use Bugsnag\Client;
use Bugsnag\Report;
use Psr\Log\LoggerInterface;

/**
 * Needs a logger, like the EasyErrorHandler client configurator does through its error details resolver.
 */
final readonly class LoggerDependentClientConfiguratorStub
{
    public function __construct(
        private LoggerInterface $logger,
    ) {}

    public function configure(Client $client): void
    {
        $client->registerCallback(function (Report $report): void {
            $report->addMetaData([
                'logger' => [
                    'class' => $this->logger::class,
                ],
            ]);
        });
    }
}
