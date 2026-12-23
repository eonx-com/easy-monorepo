<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application\AppMetric\Client;

use EonX\EasyServerless\AppMetric\ValueObject\AppMetric;
use EonX\EasyServerless\Tests\Application\AbstractApplicationTestCase;
use Monolog\Handler\TestHandler;

final class AppMetricClientTest extends AbstractApplicationTestCase
{
    public function testSendMetricUsesConfiguredNamespace(): void
    {
        /** @var \EonX\EasyServerless\AppMetric\Client\AppMetricClientInterface $sut */
        $sut = self::getService('app.app_metric_client');

        $sut->sendMetric(AppMetric::create('some-metric'));

        self::assertTrue(
            self::getService(TestHandler::class)->hasDebug('[appMetric][some-namespace_some-metric]')
        );
    }
}
