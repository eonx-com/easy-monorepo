<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Math\Constraint;

use EonX\EasyUtils\Math\Constraint\Number;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use ReflectionClass;

final class NumberTest extends AbstractUnitTestCase
{
    public function testGetDefaultOptionReturnsConstraints(): void
    {
        $sut = new ReflectionClass(Number::class)
            ->newInstanceWithoutConstructor();

        $result = $sut->getDefaultOption();

        self::assertSame('constraints', $result);
    }

    public function testGetRequiredOptionsReturnsConstraints(): void
    {
        $sut = new ReflectionClass(Number::class)
            ->newInstanceWithoutConstructor();

        $result = $sut->getRequiredOptions();

        self::assertSame(['constraints'], $result);
    }
}
