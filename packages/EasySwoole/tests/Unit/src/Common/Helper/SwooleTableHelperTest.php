<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Common\Helper;

use EonX\EasySwoole\Common\Enum\SwooleTableColumnType;
use EonX\EasySwoole\Common\Helper\SwooleTableHelper;
use EonX\EasySwoole\Common\ValueObject\SwooleTableColumnDefinition;
use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use stdClass;
use Swoole\Table;
use UnexpectedValueException;

#[RequiresPhpExtension('openswoole')]
final class SwooleTableHelperTest extends AbstractUnitTestCase
{
    public function testCreateFailsWithInvalidColumnDefinition(): void
    {
        $this->expectExceptionObject(new UnexpectedValueException(\sprintf(
            'Column definition must be instance of "%s"',
            SwooleTableColumnDefinition::class
        )));

        SwooleTableHelper::create(1, [new stdClass()]);
    }

    public function testCreateReturnsTableWithColumns(): void
    {
        $result = SwooleTableHelper::create(1, [
            new SwooleTableColumnDefinition('some_float', SwooleTableColumnType::Float),
            new SwooleTableColumnDefinition('some_int', SwooleTableColumnType::Int),
            new SwooleTableColumnDefinition('some_string', SwooleTableColumnType::String, 10),
        ]);

        $row = [
            'some_float' => 1.5,
            'some_int' => 2,
            'some_string' => 'some-value',
        ];
        $result->set('some_key', $row);
        self::assertEquals($row, $result->get('some_key'));
    }

    public function testGetTableClassWithoutExtension(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            echo EonX\EasySwoole\Common\Helper\SwooleTableHelper::getTableClass();
            PHP, disabledExtension: 'openswoole');

        self::assertSame(Table::class, $output);
    }
}
