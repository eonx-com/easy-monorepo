<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Common\ValueObject;

use EonX\EasySwoole\Caching\Enum\CacheTableColumn;
use EonX\EasySwoole\Common\Enum\SwooleTableColumnType;
use EonX\EasySwoole\Common\ValueObject\SwooleTableColumnDefinition;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use InvalidArgumentException;

final class SwooleTableColumnDefinitionTest extends AbstractUnitTestCase
{
    public function testItFailsWithIntegerBackedEnumName(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException(\sprintf(
            'The backed case of the "%s" backed enum has to be a string.',
            SwooleTableColumnType::class
        )));

        new SwooleTableColumnDefinition(SwooleTableColumnType::Int, SwooleTableColumnType::Int);
    }

    public function testItResolvesNameFromStringBackedEnum(): void
    {
        $sut = new SwooleTableColumnDefinition(CacheTableColumn::Expiry, SwooleTableColumnType::Int);

        self::assertSame('expiry', $sut->name);
    }
}
