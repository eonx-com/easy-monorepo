<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Logging\Formatter;

use DateTimeImmutable;
use EonX\EasySwoole\Logging\Formatter\SimpleFormatter;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use Monolog\Level;
use Monolog\LogRecord;

final class SimpleFormatterTest extends AbstractUnitTestCase
{
    public function testFormatBatch(): void
    {
        $sut = new SimpleFormatter('[some-prefix]');

        $result = $sut->formatBatch([
            new LogRecord(new DateTimeImmutable(), 'some-channel', Level::Debug, 'Some message'),
            new LogRecord(new DateTimeImmutable(), 'some-channel', Level::Debug, 'Other message'),
        ]);

        self::assertSame("[some-prefix] Some message\n[some-prefix] Other message\n", $result);
    }
}
