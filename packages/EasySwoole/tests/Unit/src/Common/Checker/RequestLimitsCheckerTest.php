<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Common\Checker;

use EonX\EasySwoole\Common\Checker\RequestLimitsChecker;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;

final class RequestLimitsCheckerTest extends AbstractUnitTestCase
{
    public function testStateIsCompromisedAtLimit(): void
    {
        $sut = new RequestLimitsChecker(3, 3, 5);

        $results = [
            $sut->isApplicationStateCompromised(),
            $sut->isApplicationStateCompromised(),
            $sut->isApplicationStateCompromised(),
            $sut->isApplicationStateCompromised(),
        ];

        self::assertSame([false, false, true, true], $results);
        self::assertSame(5, $sut->getPriority());
    }
}
