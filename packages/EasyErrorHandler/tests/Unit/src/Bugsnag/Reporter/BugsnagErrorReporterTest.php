<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Bugsnag\Reporter;

use EonX\EasyErrorHandler\Bugsnag\Ignorer\BugsnagExceptionIgnorerInterface;
use EonX\EasyErrorHandler\Bugsnag\Ignorer\DefaultBugsnagExceptionIgnorer;
use EonX\EasyErrorHandler\Bugsnag\Reporter\BugsnagErrorReporter;
use EonX\EasyErrorHandler\Common\Resolver\ErrorLogLevelResolver;
use EonX\EasyErrorHandler\Tests\Stub\Client\BugsnagClientStub;
use EonX\EasyErrorHandler\Tests\Stub\Exception\BaseExceptionStub;
use EonX\EasyErrorHandler\Tests\Unit\AbstractUnitTestCase;
use Exception;
use Monolog\Level;
use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;

final class BugsnagErrorReporterTest extends AbstractUnitTestCase
{
    /**
     * @see testReportWithIgnoredExceptionsResolver
     */
    public static function provideDataForReportWithIgnoredExceptionsResolver(): iterable
    {
        yield 'Reported' => [
            'shouldIgnore' => false,
            'throwable' => new BaseExceptionStub()
                ->setLogLevel(Level::Critical)->setSubCode(1),
        ];

        yield 'Ignored' => [
            'shouldIgnore' => true,
            'throwable' => new BaseExceptionStub()
                ->setLogLevel(Level::Critical)->setSubCode(2),
        ];
    }

    /**
     * @see testReport
     */
    public static function provideReportData(): iterable
    {
        yield 'Report unexpected exception with no log level' => [
            'shouldReport' => true,
            'throwable' => new Exception(),
            'threshold' => null,
            'ignoredExceptions' => null,
        ];

        yield 'Report same log level as threshold' => [
            'shouldReport' => true,
            'throwable' => new BaseExceptionStub()
                ->setLogLevel(Level::Error),
            'threshold' => Level::Error,
            'ignoredExceptions' => null,
        ];

        yield 'Report higher log level as threshold' => [
            'shouldReport' => true,
            'throwable' => new BaseExceptionStub()
                ->setLogLevel(Level::Critical),
            'threshold' => Level::Error,
            'ignoredExceptions' => null,
        ];

        yield 'Do not report lower log level than threshold' => [
            'shouldReport' => false,
            'throwable' => new BaseExceptionStub()
                ->setLogLevel(Level::Critical),
            'threshold' => Level::Emergency,
            'ignoredExceptions' => null,
        ];

        yield 'Do not report ignored exceptions' => [
            'shouldReport' => false,
            'throwable' => new BaseExceptionStub()
                ->setLogLevel(Level::Error),
            'threshold' => Level::Error,
            'ignoredExceptions' => [BaseExceptionStub::class],
        ];
    }

    public function testGetPriority(): void
    {
        $sut = new BugsnagErrorReporter(new BugsnagClientStub(), [], new ErrorLogLevelResolver(), priority: 5);

        $result = $sut->getPriority();

        self::assertSame(5, $result);
    }

    /**
     * @param array<class-string<\Throwable>>|null $ignoredExceptions
     */
    #[DataProvider('provideReportData')]
    public function testReport(
        bool $shouldReport,
        Throwable $throwable,
        ?Level $threshold = null,
        ?array $ignoredExceptions = null,
    ): void {
        $stub = new BugsnagClientStub();
        $reporter = new BugsnagErrorReporter(
            $stub,
            [new DefaultBugsnagExceptionIgnorer($ignoredExceptions ?? [])],
            new ErrorLogLevelResolver(),
            $threshold
        );

        $reporter->report($throwable);

        self::assertSame(0, $reporter->getPriority());
        self::assertSame($shouldReport, \count($stub->getCalls()) > 0);
    }

    #[DataProvider('provideDataForReportWithIgnoredExceptionsResolver')]
    public function testReportWithIgnoredExceptionsResolver(bool $shouldIgnore, Throwable $throwable): void
    {
        $exceptionIgnorer = new class implements BugsnagExceptionIgnorerInterface {
            public function shouldIgnore(Throwable $throwable): bool
            {
                if ($throwable instanceof BaseExceptionStub) {
                    return $throwable->getSubCode() === 2;
                }

                return false;
            }
        };
        $stub = new BugsnagClientStub();
        $reporter = new BugsnagErrorReporter(
            $stub,
            [$exceptionIgnorer],
            new ErrorLogLevelResolver(),
            null
        );

        $reporter->report($throwable);

        self::assertSame(0, $reporter->getPriority());
        self::assertSame($shouldIgnore, \count($stub->getCalls()) === 0);
    }
}
