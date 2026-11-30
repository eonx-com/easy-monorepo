<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\src\Common\Resetter;

use EonX\EasySwoole\Common\Resetter\SymfonyServicesAppStateResetter;
use EonX\EasySwoole\Tests\Stub\Resetter\ServicesResetterStub;
use EonX\EasySwoole\Tests\Stub\Resetter\ShutdownServicesResetterStub;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use Symfony\Contracts\Service\ShutdownInterface;

final class SymfonyServicesAppStateResetterTest extends AbstractUnitTestCase
{
    public function testItDoesNothingWithoutServicesResetter(): void
    {
        $sut = new SymfonyServicesAppStateResetter();

        $sut->resetState();
        $sut->reset(true);

        self::assertSame(0, $sut->getPriority());
    }

    public function testItForwardsShutdownToServicesResetter(): void
    {
        if (\interface_exists(ShutdownInterface::class) === false) {
            self::markTestSkipped('ShutdownInterface is not available in the installed symfony/service-contracts.');
        }

        $servicesResetter = new ShutdownServicesResetterStub();
        $sut = new SymfonyServicesAppStateResetter($servicesResetter);

        $sut->resetState();
        $sut->reset(true);

        self::assertSame([false, true], $servicesResetter->getCalls());
    }

    public function testItResetsServicesResetter(): void
    {
        $servicesResetter = new ServicesResetterStub();
        $sut = new SymfonyServicesAppStateResetter($servicesResetter);

        $sut->resetState();
        $sut->reset();
        $sut->reset(true);

        self::assertSame(3, $servicesResetter->getResetCount());
    }
}
