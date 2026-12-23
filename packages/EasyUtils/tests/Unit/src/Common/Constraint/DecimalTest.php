<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Common\Constraint;

use EonX\EasyUtils\Common\Constraint\Decimal;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;

final class DecimalTest extends AbstractUnitTestCase
{
    public function testGetRequiredOptionsReturnsPrecisions(): void
    {
        $sut = new Decimal(minPrecision: 1, maxPrecision: 3);

        $result = $sut->getRequiredOptions();

        self::assertSame(['minPrecision', 'maxPrecision'], $result);
    }
}
