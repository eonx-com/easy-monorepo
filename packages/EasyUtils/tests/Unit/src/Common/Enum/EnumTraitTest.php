<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Common\Enum;

use EonX\EasyUtils\Tests\Fixture\App\Enum\ThemeColor;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;

final class EnumTraitTest extends AbstractUnitTestCase
{
    public function testCaseValuesSucceeds(): void
    {
        $result = ThemeColor::caseValues();

        self::assertSame(['dark', 'light'], $result);
    }

    public function testExtractValuesSucceeds(): void
    {
        $result = ThemeColor::extractValues([ThemeColor::Light]);

        self::assertSame(['light'], $result);
    }

    public function testHasCaseReturnsFalseWhenCaseDoesNotExist(): void
    {
        $result = ThemeColor::hasCase('blue');

        self::assertFalse($result);
    }

    public function testHasCaseReturnsTrueWhenCaseExists(): void
    {
        $result = ThemeColor::hasCase('dark');

        self::assertTrue($result);
    }
}
