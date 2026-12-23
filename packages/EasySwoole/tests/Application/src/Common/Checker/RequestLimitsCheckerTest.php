<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Common\Checker;

use EonX\EasySwoole\Common\Checker\RequestLimitsChecker;
use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;

final class RequestLimitsCheckerTest extends AbstractApplicationTestCase
{
    use PrivatePropertyAccessTrait;

    public function testLimitIsBetweenMinimumAndMaximum(): void
    {
        self::bootKernel(['environment' => 'request_limits_range']);
        $sut = self::getService(RequestLimitsChecker::class);

        $result = self::getPrivatePropertyValue($sut, 'limit');

        self::assertGreaterThan(1000, $result);
        self::assertLessThan(\PHP_INT_MAX, $result);
    }
}
