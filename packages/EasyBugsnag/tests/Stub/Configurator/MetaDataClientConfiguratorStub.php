<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Stub\Configurator;

use Bugsnag\Client;
use Bugsnag\Report;
use EonX\EasyBugsnag\Common\Configurator\AbstractClientConfigurator;

final class MetaDataClientConfiguratorStub extends AbstractClientConfigurator
{
    public function __construct(
        private readonly string $reference,
        ?int $priority = null,
    ) {
        parent::__construct($priority);
    }

    public function configure(Client $bugsnag): void
    {
        $bugsnag->registerCallback(function (Report $report): void {
            $references = $report->getMetaData()['some-data']['references'] ?? [];

            $report->addMetaData([
                'some-data' => [
                    'references' => [...$references, $this->reference],
                ],
            ]);
        });
    }
}
