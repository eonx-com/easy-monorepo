<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\PhpUnit;

use EonX\EasyTest\Monolog\Processor\LogCollectorProcessor;
use Monolog\Handler\NullHandler;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;

abstract class AbstractMonologTestCase extends TestCase
{
    public function testFirstCollectsARecord(): void
    {
        new Logger('some-channel', [new NullHandler()], [new LogCollectorProcessor()])->info('some-message');

        self::assertCount(1, LogCollectorProcessor::getRecords());
    }

    public function testSecondHasNoRecords(): void
    {
        self::assertSame([], LogCollectorProcessor::getRecords());
    }
}
