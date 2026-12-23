<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Unit\Formatter;

use Carbon\Carbon;
use DateTimeZone;
use EonX\EasyLogging\Formatter\JsonFormatter;
use EonX\EasyLogging\Tests\Unit\AbstractUnitTestCase;
use Monolog\Handler\StreamHandler;
use Monolog\JsonSerializableDateTimeImmutable;
use Monolog\Level;
use Monolog\Logger;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\DataProvider;

final class JsonFormatterTest extends AbstractUnitTestCase
{
    /**
     * @see testCreateLogFormat
     */
    public static function provideCreateLogFormatData(): iterable
    {
        yield 'DateTime format' => [
            static function (Logger $logger): void {
                $logger->debug('my-message', [
                    'carbon' => Carbon::createFromFormat('dmY', '06081993'),
                ]);
            },
            static function (string $logContents): void {
                self::assertJson($logContents);

                /** @var array $json */
                $json = \json_decode($logContents, true);

                self::assertInstanceOf(
                    Carbon::class,
                    Carbon::createFromFormat('Y-m-d\TH:i:sP', $json['context']['carbon'])
                );
            },
        ];
    }

    /**
     * @throws \Exception
     */
    #[DataProvider('provideCreateLogFormatData')]
    public function testCreateLogFormat(callable $log, callable $assert): void
    {
        $stream = \fopen('php://memory', 'rw+');

        if (\is_resource($stream) === false) {
            return;
        }

        $handler = new StreamHandler($stream)
            ->setFormatter(new JsonFormatter());
        $logger = new Logger('test', [$handler]);

        $log($logger);

        \rewind($stream);
        $logContents = (string) \fread($stream, 2048);
        \fclose($stream);

        $assert($logContents);
    }

    public function testItFormatsDatesOfRecordWithoutMicroseconds(): void
    {
        $record = new LogRecord(
            datetime: self::createDateTime('2026-10-21', '+10:00'),
            channel: 'some-channel',
            level: Level::Warning,
            message: 'some-message',
            context: [
                'some-date' => self::createDateTime('2026-10-22', '+00:00'),
                'some-key' => 'some-value',
                'some-list' => [
                    'some-nested-date' => self::createDateTime('2026-10-23', '-05:00'),
                ],
            ],
        );

        $result = new JsonFormatter()
            ->format($record);

        self::assertJsonStringEqualsJsonString(
            <<<'JSON'
                {
                    "message": "some-message",
                    "context": {
                        "some-date": "2026-10-22T10:00:00+00:00",
                        "some-key": "some-value",
                        "some-list": {
                            "some-nested-date": "2026-10-23T10:00:00-05:00"
                        }
                    },
                    "level": 300,
                    "level_name": "WARNING",
                    "channel": "some-channel",
                    "datetime": "2026-10-21T10:00:00+10:00",
                    "extra": {}
                }
                JSON,
            $result
        );
    }

    public function testItLimitsDepthOfContext(): void
    {
        $context = ['some-too-deep-value'];

        for ($level = 0; $level < 10; $level++) {
            $context = [$context];
        }

        $result = new JsonFormatter()
            ->format(new LogRecord(
                datetime: self::createDateTime('2026-10-21', '+10:00'),
                channel: 'some-channel',
                level: Level::Warning,
                message: 'some-message',
                context: $context,
            ));

        self::assertStringContainsString('Over 9 levels deep, aborting normalization', $result);
        self::assertStringNotContainsString('some-too-deep-value', $result);
    }

    private static function createDateTime(string $date, string $timezone): JsonSerializableDateTimeImmutable
    {
        return new JsonSerializableDateTimeImmutable(true, new DateTimeZone($timezone))
            ->modify($date . ' 10:00:00.123456');
    }
}
