<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Common\Configurator;

use Bugsnag\Client;
use EonX\EasyBugsnag\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;

final class AppNameClientConfiguratorTest extends AbstractUnitTestCase
{
    #[WithEnvironmentVariable('SOME_APP_NAME', 'some-app')]
    public function testReportHasAppName(): void
    {
        self::bootKernel(['environment' => 'app_name']);

        self::getService(Client::class)->notifyError('Some error', 'Some message');

        self::assertSame([
            'name' => 'some-app',
        ], $this->sendReport()['metaData']['app']);
    }

    #[WithEnvironmentVariable('SOME_APP_NAME', '')]
    public function testReportHasNoAppNameWhenEnvVarIsEmpty(): void
    {
        self::bootKernel(['environment' => 'app_name']);

        self::getService(Client::class)->notifyError('Some error', 'Some message');

        self::assertArrayNotHasKey('app', $this->sendReport()['metaData']);
    }

    #[WithEnvironmentVariable('SOME_APP_NAME')]
    public function testReportHasNoAppNameWhenEnvVarIsNotSet(): void
    {
        self::bootKernel(['environment' => 'app_name']);

        self::getService(Client::class)->notifyError('Some error', 'Some message');

        self::assertArrayNotHasKey('app', $this->sendReport()['metaData']);
    }
}
