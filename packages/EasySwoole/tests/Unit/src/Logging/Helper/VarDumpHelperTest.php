<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Logging\Helper;

use EonX\EasySwoole\Logging\Helper\VarDumpHelper;
use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;

final class VarDumpHelperTest extends AbstractUnitTestCase
{
    public function testDumpReturnsHtml(): void
    {
        $result = VarDumpHelper::dump(['some' => 'value']);

        self::assertStringContainsString('<pre class=sf-dump', $result);
        self::assertStringContainsString('value', $result);
    }

    public function testDumpReturnsTextWhenVarDumperIsNotInstalled(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            use EonX\EasySwoole\Logging\Helper\VarDumpHelper;
            use EonX\EasySwoole\Tests\Fixture\Autoloader\HiddenClassAutoloader;
            use Symfony\Component\VarDumper\Cloner\VarCloner;

            HiddenClassAutoloader::register(VarCloner::class);

            echo VarDumpHelper::dump(['some' => 'value']);
            PHP);

        self::assertSame("Array\n(\n    [some] => value\n)\n", $output);
    }
}
