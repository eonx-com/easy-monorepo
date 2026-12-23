<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Logging\Factory;

use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;

final class MonologLoggerFactoryTest extends AbstractUnitTestCase
{
    public function testItCreatesLoggerWithTimezone(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            use EonX\EasySwoole\Logging\Factory\MonologLoggerFactory;

            (new MonologLoggerFactory('Asia/Dubai'))->create()->debug('Some message');
            (new MonologLoggerFactory())->create()->debug('Other message');
            PHP);

        self::assertMatchesRegularExpression('/^\[.+\+04:00\] swoole\.DEBUG: Some message/m', $output);
        self::assertMatchesRegularExpression('/^\[.+\+00:00\] swoole\.DEBUG: Other message/m', $output);
    }
}
