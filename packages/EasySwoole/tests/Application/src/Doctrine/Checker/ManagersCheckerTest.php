<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Doctrine\Checker;

use EonX\EasySwoole\Doctrine\Checker\ManagersChecker;
use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;

final class ManagersCheckerTest extends AbstractApplicationTestCase
{
    public function testStateIsCompromisedWhenManagerIsClosed(): void
    {
        $sut = self::getService(ManagersChecker::class);
        $resultBeforeClose = $sut->isApplicationStateCompromised();
        self::getEntityManager()->close();

        $result = $sut->isApplicationStateCompromised();

        self::assertFalse($resultBeforeClose);
        self::assertTrue($result);
    }
}
