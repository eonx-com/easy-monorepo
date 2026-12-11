<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Math\Helper;

use EonX\EasyUtils\Math\Helper\MathHelper;
use EonX\EasyUtils\Math\Helper\MathHelperInterface;
use EonX\EasyUtils\Tests\Unit\AbstractMathHelperTestCase;

final class MathHelperTest extends AbstractMathHelperTestCase
{
    public function testAbsSucceedsWithValueBelowScale(): void
    {
        $math = new MathHelper(scale: 2);

        $result = $math->abs('-1e-3', 3);

        self::assertSame('0.001', $result);
    }

    protected function getMath(): MathHelperInterface
    {
        return new MathHelper();
    }
}
