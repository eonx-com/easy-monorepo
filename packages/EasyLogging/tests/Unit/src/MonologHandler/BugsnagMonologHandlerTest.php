<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Unit\MonologHandler;

use Bugsnag\Client;
use Bugsnag\Configuration;
use DateTimeImmutable;
use EonX\EasyLogging\MonologHandler\BugsnagMonologHandler;
use EonX\EasyLogging\Resolver\BugsnagSeverityResolver;
use EonX\EasyLogging\Tests\Unit\AbstractSymfonyTestCase;
use Monolog\Formatter\LineFormatter;
use Monolog\Level;
use Monolog\LogRecord;

final class BugsnagMonologHandlerTest extends AbstractSymfonyTestCase
{
    public function testItCallsBugsnagClientClosureOnceAndReportsToReturnedClient(): void
    {
        $client = new Client(new Configuration('some-api-key'));
        $closureCallsCount = 0;
        $sut = new BugsnagMonologHandler(
            new BugsnagSeverityResolver(),
            static function () use ($client, &$closureCallsCount): Client {
                $closureCallsCount++;

                return $client;
            }
        );

        foreach (['first message', 'second message'] as $message) {
            $sut->handle(new LogRecord(
                datetime: new DateTimeImmutable(),
                channel: 'app',
                level: Level::Error,
                message: $message,
            ));
        }

        self::assertSame(1, $closureCallsCount);
        /** @var object $clientHttp */
        $clientHttp = self::getPrivatePropertyValue($client, 'http');
        /** @var \Bugsnag\Report[] $reports */
        $reports = self::getPrivatePropertyValue($clientHttp, 'queue');
        self::assertCount(2, $reports);
        self::assertSame('first message', $reports[0]->getName());
        self::assertSame('second message', $reports[1]->getName());
    }

    public function testItDoesNotCallBugsnagClientClosureWhenCreated(): void
    {
        $closureCallsCount = 0;

        new BugsnagMonologHandler(
            new BugsnagSeverityResolver(),
            static function () use (&$closureCallsCount): Client {
                $closureCallsCount++;

                return new Client(new Configuration('some-api-key'));
            }
        );

        self::assertSame(0, $closureCallsCount);
    }

    public function testItFormatsReportMessageWithoutContextAndExtraByDefault(): void
    {
        $client = new Client(new Configuration('some-api-key'));
        $sut = new BugsnagMonologHandler(new BugsnagSeverityResolver(), $client);

        $sut->handle(new LogRecord(
            datetime: new DateTimeImmutable('2026-10-21T10:00:00+00:00'),
            channel: 'app',
            level: Level::Error,
            message: 'message',
            context: [
                'key' => 'value',
            ],
            extra: [
                'extra-key' => 'extra-value',
            ],
        ));

        /** @var object $clientHttp */
        $clientHttp = self::getPrivatePropertyValue($client, 'http');
        /** @var \Bugsnag\Report[] $reports */
        $reports = self::getPrivatePropertyValue($clientHttp, 'queue');
        self::assertCount(1, $reports);
        $report = $reports[0];
        self::assertSame('message', $report->getName());
        self::assertSame('[2026-10-21T10:00:00+00:00] app.ERROR: message', $report->getMessage());
        self::assertSame(
            [
                'context' => [
                    'key' => 'value',
                ],
                'extra' => [
                    'extra-key' => 'extra-value',
                ],
            ],
            $report->getMetaData()
        );
    }

    public function testItSkipsRecordWrittenWhileBugsnagClientClosureIsResolving(): void
    {
        $client = new Client(new Configuration('some-api-key'));
        $closureCallsCount = 0;
        $sut = null;
        $sut = new BugsnagMonologHandler(
            new BugsnagSeverityResolver(),
            static function () use ($client, &$closureCallsCount, &$sut): Client {
                $closureCallsCount++;

                // Only on the first call, so that a missing guard fails the assertions instead of recursing forever
                if ($closureCallsCount === 1) {
                    $sut?->handle(new LogRecord(
                        datetime: new DateTimeImmutable(),
                        channel: 'app',
                        level: Level::Error,
                        message: 'inner message',
                    ));
                }

                return $client;
            }
        );

        $sut->handle(new LogRecord(
            datetime: new DateTimeImmutable(),
            channel: 'app',
            level: Level::Error,
            message: 'outer message',
        ));

        self::assertSame(1, $closureCallsCount);
        /** @var object $clientHttp */
        $clientHttp = self::getPrivatePropertyValue($client, 'http');
        /** @var \Bugsnag\Report[] $reports */
        $reports = self::getPrivatePropertyValue($clientHttp, 'queue');
        self::assertCount(1, $reports);
        self::assertSame('outer message', $reports[0]->getName());
    }

    public function testItSucceeds(): void
    {
        $client = new Client(new Configuration('some-api-key'));
        $sut = new BugsnagMonologHandler(new BugsnagSeverityResolver(), $client);
        $sut->setFormatter(new LineFormatter('formatted'));

        $sut->handle(new LogRecord(
            datetime: new DateTimeImmutable(),
            channel: 'app',
            level: Level::Warning,
            message: 'message',
            context: [],
            extra: [],
            formatted: 'formatted',
        ));

        /** @var object $clientHttp */
        $clientHttp = self::getPrivatePropertyValue($client, 'http');
        /** @var \Bugsnag\Report[] $reports */
        $reports = self::getPrivatePropertyValue($clientHttp, 'queue');
        self::assertCount(1, $reports);
        $report = $reports[0];
        self::assertSame('warning', $report->getSeverity());
        self::assertSame('message', $report->getName());
        self::assertSame('formatted', $report->getMessage());
    }

    public function testItSucceedsAndDoNothingWithExceptionHandledByEasyErrorHandler(): void
    {
        $client = new Client(new Configuration('some-api-key'));
        $sut = new BugsnagMonologHandler(new BugsnagSeverityResolver(), $client);
        $sut->setFormatter(new LineFormatter('formatted'));

        $sut->handle(new LogRecord(
            datetime: new DateTimeImmutable(),
            channel: 'app',
            level: Level::Warning,
            message: 'message',
            context: [
                'exception_reported_by_error_handler' => true,
            ],
            extra: [],
            formatted: 'formatted'
        ));

        /** @var object $clientHttp */
        $clientHttp = self::getPrivatePropertyValue($client, 'http');
        $reports = self::getPrivatePropertyValue($clientHttp, 'queue');
        self::assertEmpty($reports);
    }
}
