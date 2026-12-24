<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application\EasyBugsnag\Configurator;

use Bugsnag\Report;
use EonX\EasyServerless\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;

final class AwsLambdaConfiguratorTest extends AbstractApplicationTestCase
{
    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    #[WithEnvironmentVariable('_HANDLER', 'some-handler')]
    public function testReportHasLambdaMetaData(): void
    {
        $_SERVER['LAMBDA_INVOCATION_CONTEXT'] = '{"awsRequestId":"some-request-id"}';
        $_SERVER['LAMBDA_REQUEST_CONTEXT'] = '{"stage":"some-stage"}';
        $metaData = [];
        /** @var \Bugsnag\Client $client */
        $client = self::getService('app.bugsnag_client');
        $client->registerCallback(static function (Report $report) use (&$metaData): bool {
            $metaData = $report->getMetaData();

            return false;
        });

        $client->notifyError('Some error', 'Some message');

        self::assertSame([
            'handler' => 'some-handler',
            'invocation' => [
                'awsRequestId' => 'some-request-id',
            ],
            'request' => [
                'stage' => 'some-stage',
            ],
            'taskRoot' => '/var/task',
        ], $metaData['lambda']);
    }
}
