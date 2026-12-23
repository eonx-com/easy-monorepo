<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Messenger\Stamp;

use EonX\EasyLock\Messenger\Stamp\WithLockDataStamp;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;

final class WithLockDataStampTest extends AbstractUnitTestCase
{
    public function testGetLockDataReturnsResourceAndTtl(): void
    {
        $sut = new WithLockDataStamp('some-resource', 120.0);

        $result = $sut->getLockData();

        self::assertSame('some-resource', $result->getResource());
        self::assertSame(120.0, $result->getTtl());
    }
}
