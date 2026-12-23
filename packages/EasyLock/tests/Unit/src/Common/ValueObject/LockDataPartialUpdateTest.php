<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Common\ValueObject;

use EonX\EasyLock\Common\ValueObject\LockData;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;

final class LockDataPartialUpdateTest extends AbstractUnitTestCase
{
    public function testUpdateChangesOnlyResource(): void
    {
        $sut = new LockData('some-resource', 120.0, false);

        $sut->update(resource: 'other-resource');

        self::assertSame('other-resource', $sut->getResource());
        self::assertSame(120.0, $sut->getTtl());
        self::assertFalse($sut->shouldRetry());
    }

    public function testUpdateChangesOnlyRetry(): void
    {
        $sut = new LockData('some-resource', 120.0, true);

        $sut->update(shouldRetry: false);

        self::assertSame('some-resource', $sut->getResource());
        self::assertSame(120.0, $sut->getTtl());
        self::assertFalse($sut->shouldRetry());
    }
}
