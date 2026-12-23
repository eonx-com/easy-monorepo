<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Common\Driver;

use EonX\EasyErrorHandler\Common\Driver\IpAddressVerboseStrategyDriver;
use PHPUnit\Framework\TestCase;

final class IpAddressVerboseStrategyDriverTest extends TestCase
{
    public function testGetPriority(): void
    {
        $sut = new IpAddressVerboseStrategyDriver([], 5);

        $result = $sut->getPriority();

        self::assertSame(5, $result);
    }
}
