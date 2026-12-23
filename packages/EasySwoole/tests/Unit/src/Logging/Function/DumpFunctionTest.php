<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Logging\Function;

use EonX\EasySwoole\Logging\Exception\SwooleDdException;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;

final class DumpFunctionTest extends AbstractUnitTestCase
{
    public function testFunctionsAreDeclaredOnce(): void
    {
        $functions = \get_defined_functions()['user'];

        require __DIR__ . '/../../../../../src/Logging/Function/dump.php';

        self::assertContains('swoole_dd', $functions);
        self::assertContains('swoole_dump', $functions);
        self::assertSame($functions, \get_defined_functions()['user']);
    }

    public function testSwooleDdOutputsValuesAndThrows(): void
    {
        $this->expectOutputRegex('/some-value.+other-value/s');
        $this->expectExceptionObject(new SwooleDdException('swoole_dd'));

        \swoole_dd('some-value', 'other-value');
    }

    public function testSwooleDumpOutputsValues(): void
    {
        $this->expectOutputRegex('/some-value.+other-value/s');

        \swoole_dump('some-value', 'other-value');
    }
}
