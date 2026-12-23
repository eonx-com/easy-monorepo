<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Common\Configurator;

use Bugsnag\Client;
use EonX\EasyBugsnag\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\HttpKernel\Kernel;

final class RuntimeVersionClientConfiguratorTest extends AbstractUnitTestCase
{
    public function testReportHasPhpAndSymfonyVersions(): void
    {
        self::getService(Client::class)->notifyError('Some error', 'Some message');

        self::assertSame([
            'php' => \PHP_VERSION,
            'symfony' => Kernel::VERSION,
        ], $this->sendReport()['device']['runtimeVersions']);
    }
}
