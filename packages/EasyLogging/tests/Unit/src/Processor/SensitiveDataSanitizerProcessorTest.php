<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Unit\Processor;

use DateTimeImmutable;
use EonX\EasyLogging\Processor\SensitiveDataSanitizerProcessor;
use EonX\EasyLogging\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyUtils\SensitiveData\Sanitizer\SensitiveDataSanitizer;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\LogRecord;

final class SensitiveDataSanitizerProcessorTest extends AbstractUnitTestCase
{
    public function testItMasksSensitiveDataOfFormattedRecord(): void
    {
        $sut = new SensitiveDataSanitizerProcessor(new SensitiveDataSanitizer(['password'], '*REDACTED*'));

        $result = $sut(new LogRecord(
            datetime: new DateTimeImmutable(),
            channel: 'some-channel',
            level: Level::Warning,
            message: 'some-message',
            formatted: '{"password":"some-secret","some-key":"some-value"}',
        ));

        self::assertSame('{"password":"*REDACTED*","some-key":"some-value"}', $result->formatted);
    }

    public function testItMasksSensitiveDataOfRecord(): void
    {
        $handler = new TestHandler();
        $sut = new SensitiveDataSanitizerProcessor(new SensitiveDataSanitizer(['password'], '*REDACTED*'));
        $logger = new Logger('some-channel', [$handler], [
            static function (LogRecord $record): LogRecord {
                $record->extra = [
                    'password' => 'some-extra-secret',
                    'some-key' => 'some-extra-value',
                ];

                return $record;
            },
            $sut,
        ]);

        $logger->warning('{"password":"some-message-secret","some-key":"some-message-value"}', [
            'password' => 'some-context-secret',
            'some-key' => 'some-context-value',
        ]);

        $record = $handler->getRecords()[0];
        self::assertSame('some-channel', $record->channel);
        self::assertSame(Level::Warning, $record->level);
        self::assertSame('{"password":"*REDACTED*","some-key":"some-message-value"}', $record->message);
        self::assertSame([
            'password' => '*REDACTED*',
            'some-key' => 'some-context-value',
        ], $record->context);
        self::assertSame([
            'password' => '*REDACTED*',
            'some-key' => 'some-extra-value',
        ], $record->extra);
    }
}
