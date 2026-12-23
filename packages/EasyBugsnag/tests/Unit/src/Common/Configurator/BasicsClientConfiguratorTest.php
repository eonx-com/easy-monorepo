<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Common\Configurator;

use Bugsnag\Client;
use EonX\EasyBugsnag\Tests\Unit\AbstractUnitTestCase;

final class BasicsClientConfiguratorTest extends AbstractUnitTestCase
{
    public function testReportHasReleaseStageAndPathsOfProject(): void
    {
        self::bootKernel();
        $client = self::getService(Client::class);
        $projectDir = self::$kernel?->getProjectDir();

        $client->notifyError('Some error', 'Some message');

        self::assertSame('test', $this->sendReport()['app']['releaseStage']);
        $config = $client->getConfig();
        self::assertSame('src/SomeClass.php', $config->getStrippedFilePath($projectDir . '/src/SomeClass.php'));
        self::assertTrue($config->isInProject($projectDir . '/src/SomeClass.php'));
        self::assertFalse($config->isInProject($projectDir . '/vendor/SomeClass.php'));
    }
}
