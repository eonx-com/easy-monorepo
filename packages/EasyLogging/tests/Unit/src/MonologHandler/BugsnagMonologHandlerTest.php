<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Unit\MonologHandler;

use DateTimeImmutable;
use EonX\EasyLogging\MonologHandler\BugsnagMonologHandler;
use EonX\EasyLogging\Resolver\BugsnagSeverityResolver;
use EonX\EasyLogging\Tests\Stub\Factory\BugsnagClientFactoryStub;
use EonX\EasyLogging\Tests\Unit\AbstractSymfonyTestCase;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\LogRecord;

final class BugsnagMonologHandlerTest extends AbstractSymfonyTestCase
{
    public function testItFormatsReportMessageWithoutContextAndExtraByDefault(): void
    {
        $client = BugsnagClientFactoryStub::createWithoutShutdown();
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

    public function testItReportsRecordNotReportedByErrorHandler(): void
    {
        $client = BugsnagClientFactoryStub::createWithoutShutdown();
        $logger = new Logger('some-channel', [new BugsnagMonologHandler(new BugsnagSeverityResolver(), $client)]);

        $logger->warning('some-message', [
            'exception_reported_by_error_handler' => false,
        ]);

        /** @var object $clientHttp */
        $clientHttp = self::getPrivatePropertyValue($client, 'http');
        /** @var \Bugsnag\Report[] $reports */
        $reports = self::getPrivatePropertyValue($clientHttp, 'queue');
        self::assertCount(1, $reports);
        self::assertSame('some-message', $reports[0]->getName());
    }

    public function testItStopsRecordWhenBubbleIsDisabled(): void
    {
        $nextHandler = new TestHandler();
        $sut = new BugsnagMonologHandler(
            new BugsnagSeverityResolver(),
            BugsnagClientFactoryStub::createWithoutShutdown(),
            Level::Error,
            false
        );
        $logger = new Logger('some-channel', [$sut, $nextHandler]);

        $logger->warning('some-warning');
        $logger->error('some-error');

        self::assertTrue($nextHandler->hasWarning('some-warning'));
        self::assertFalse($nextHandler->hasError('some-error'));
    }

    public function testItSucceeds(): void
    {
        $client = BugsnagClientFactoryStub::createWithoutShutdown();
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
        $client = BugsnagClientFactoryStub::createWithoutShutdown();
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
