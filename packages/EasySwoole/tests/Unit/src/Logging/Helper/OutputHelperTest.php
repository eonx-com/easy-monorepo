<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Logging\Helper;

use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;

final class OutputHelperTest extends AbstractUnitTestCase
{
    public function testWriteln(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            use EonX\EasySwoole\Logging\Helper\OutputHelper;

            OutputHelper::writeln('Some message');
            OutputHelper::writeln('Other message');
            PHP);

        self::assertSame("[php.swoole] Some message\n[php.swoole] Other message\n", $output);
    }

    public function testWritelnWhenMonologIsNotInstalled(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            use EonX\EasySwoole\Logging\Helper\OutputHelper;
            use EonX\EasySwoole\Tests\Fixture\Autoloader\HiddenClassAutoloader;
            use Monolog\Logger;

            HiddenClassAutoloader::register(Logger::class);

            OutputHelper::writeln('Some message');
            echo class_exists(Logger::class) ? 'Monolog is installed' : 'Monolog is not installed';
            PHP);

        self::assertSame("[php.swoole] Some message\nMonolog is not installed", $output);
    }
}
