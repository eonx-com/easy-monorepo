<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Common\Resetter;

use EonX\EasySwoole\Common\Resetter\SymfonyServicesAppStateResetter;
use EonX\EasySwoole\Tests\Stub\Resetter\ServicesResetterStub;
use EonX\EasySwoole\Tests\Stub\Resetter\ShutdownServicesResetterStub;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\RequiresMethod;
use Symfony\Contracts\Service\ShutdownInterface;

final class SymfonyServicesAppStateResetterTest extends AbstractUnitTestCase
{
    public function testItHasPriority(): void
    {
        $sut = new SymfonyServicesAppStateResetter(priority: 5);

        self::assertSame(5, $sut->getPriority());
    }

    public function testResetDoesNothingWithoutServicesResetter(): void
    {
        $sut = new SymfonyServicesAppStateResetter();

        $this->expectNotToPerformAssertions();

        $sut->reset(true);
    }

    #[RequiresMethod(ShutdownInterface::class, 'reset')]
    public function testResetForwardsShutdownToServicesResetter(): void
    {
        $servicesResetter = new ShutdownServicesResetterStub();
        $sut = new SymfonyServicesAppStateResetter($servicesResetter);

        $sut->reset(true);

        self::assertSame([true], $servicesResetter->getCalls());
    }

    public function testResetResetsServicesResetter(): void
    {
        $servicesResetter = new ServicesResetterStub();
        $sut = new SymfonyServicesAppStateResetter($servicesResetter);

        $sut->reset();

        self::assertSame(1, $servicesResetter->getResetCount());
    }

    public function testResetResetsServicesResetterWithoutShutdownSupportOnShutdown(): void
    {
        $servicesResetter = new ServicesResetterStub();
        $sut = new SymfonyServicesAppStateResetter($servicesResetter);

        $sut->reset(true);

        self::assertSame(1, $servicesResetter->getResetCount());
    }

    public function testResetStateResetsServicesResetter(): void
    {
        $servicesResetter = new ServicesResetterStub();
        $sut = new SymfonyServicesAppStateResetter($servicesResetter);

        $sut->resetState();

        self::assertSame(1, $servicesResetter->getResetCount());
    }

    #[RequiresMethod(ShutdownInterface::class, 'reset')]
    public function testResetStateResetsServicesResetterWithoutShutdown(): void
    {
        $servicesResetter = new ShutdownServicesResetterStub();
        $sut = new SymfonyServicesAppStateResetter($servicesResetter);

        $sut->resetState();

        self::assertSame([false], $servicesResetter->getCalls());
    }
}
