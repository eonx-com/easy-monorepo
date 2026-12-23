<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Common\Helper;

use EonX\EasySwoole\Common\Helper\FunctionHelper;
use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use OpenSwoole\Util;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

final class FunctionHelperTest extends AbstractUnitTestCase
{
    #[RequiresPhpExtension('openswoole')]
    public function testCountCpu(): void
    {
        $result = FunctionHelper::countCpu();

        self::assertSame(Util::getCPUNum(), $result);
    }

    public function testCountCpuWithSwooleFunction(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            function swoole_cpu_num(): int
            {
                return 1000;
            }

            echo EonX\EasySwoole\Common\Helper\FunctionHelper::countCpu();
            PHP);

        self::assertSame('1000', $output);
    }

    public function testCountCpuWithoutExtension(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            echo EonX\EasySwoole\Common\Helper\FunctionHelper::countCpu();
            PHP, disabledExtension: 'openswoole');

        self::assertSame('1', $output);
    }
}
