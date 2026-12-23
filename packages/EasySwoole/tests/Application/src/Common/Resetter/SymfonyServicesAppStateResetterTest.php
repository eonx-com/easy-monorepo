<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Common\Resetter;

use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;
use Symfony\Component\HttpFoundation\Response;

final class SymfonyServicesAppStateResetterTest extends AbstractApplicationTestCase
{
    public function testItResetsServicesAfterEachRequest(): void
    {
        /** @var \EonX\EasySwoole\Tests\Fixture\App\Kernel\ApplicationKernel $kernel */
        $kernel = self::bootKernel();
        /** @var \EonX\EasySwoole\Tests\Stub\Resetter\ServicesResetterStub $service */
        $service = self::getService('app.resettable_service');

        $kernel->terminate(self::createEasySwooleRequest('/some-text'), new Response());
        $kernel->terminate(self::createEasySwooleRequest('/some-text'), new Response());

        self::assertSame(2, $service->getResetCount());
    }
}
