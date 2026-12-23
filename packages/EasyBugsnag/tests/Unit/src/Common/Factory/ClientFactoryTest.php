<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Common\Factory;

use EonX\EasyBugsnag\Common\Factory\ClientFactory;
use EonX\EasyBugsnag\Tests\Fixture\App\Recorder\RequestRecorder;
use EonX\EasyBugsnag\Tests\Stub\Configurator\MetaDataClientConfiguratorStub;
use PHPUnit\Framework\TestCase;

final class ClientFactoryTest extends TestCase
{
    public function testCreateRunsConfiguratorsFromLowestToHighestPriority(): void
    {
        $recorder = new RequestRecorder();
        $client = new ClientFactory()
            ->setConfigurators([
                new MetaDataClientConfiguratorStub('highest-priority', 10),
                new MetaDataClientConfiguratorStub('lowest-priority', -10),
                new MetaDataClientConfiguratorStub('default-priority'),
            ])
            ->setHttpClient($recorder->createHttpClient())
            ->create('some-api-key');

        $client->notifyError('Some error', 'Some message');
        $client->flush();

        self::assertSame(
            ['lowest-priority', 'default-priority', 'highest-priority'],
            $recorder->getReports()[0]['metaData']['some-data']['references']
        );
    }

    public function testCreateSetsApiKey(): void
    {
        $clientFactory = new ClientFactory()
            ->setConfigurators([]);

        $client = $clientFactory->create('some-api-key');

        self::assertSame('some-api-key', $client->getApiKey());
    }
}
