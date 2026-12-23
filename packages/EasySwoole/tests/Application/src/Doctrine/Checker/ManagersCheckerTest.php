<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Doctrine\Checker;

use Doctrine\Persistence\ManagerRegistry;
use EonX\EasySwoole\Doctrine\Checker\ManagersChecker;
use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;

final class ManagersCheckerTest extends AbstractApplicationTestCase
{
    public function testItHasPriority(): void
    {
        $sut = new ManagersChecker(self::getService(ManagerRegistry::class), 5);

        self::assertSame(5, $sut->getPriority());
    }

    public function testStateIsCompromisedWhenManagerIsClosed(): void
    {
        $sut = self::getService(ManagersChecker::class);
        $resultBeforeClose = $sut->isApplicationStateCompromised();
        self::getEntityManager()->close();

        $result = $sut->isApplicationStateCompromised();

        self::assertFalse($resultBeforeClose);
        self::assertTrue($result);
    }

    public function testStateIsCompromisedWhenSecondManagerIsClosed(): void
    {
        self::bootKernel(['environment' => 'several_managers']);
        /** @var \Doctrine\ORM\EntityManagerInterface $secondManager */
        $secondManager = self::getService(ManagerRegistry::class)->getManager('second');
        $secondManager->close();

        $result = self::getService(ManagersChecker::class)->isApplicationStateCompromised();

        self::assertTrue($result);
    }
}
