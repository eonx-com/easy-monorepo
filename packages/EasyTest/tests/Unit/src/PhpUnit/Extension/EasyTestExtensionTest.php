<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\PhpUnit\Extension;

use EonX\EasyErrorHandler\Common\ErrorHandler\TraceableErrorHandlerInterface;
use EonX\EasyTest\PhpUnit\Extension\EasyTestExtension;
use EonX\EasyTest\Tests\Fixture\PhpUnit\AbstractErrorHandlerTestCase;
use EonX\EasyTest\Tests\Fixture\PhpUnit\AbstractHttpClientTestCase;
use EonX\EasyTest\Tests\Fixture\PhpUnit\AbstractMonologTestCase;
use EonX\EasyTest\Tests\Fixture\Runner\TestCaseRunner;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;

final class EasyTestExtensionTest extends TestCase
{
    private const array OPTIONS = ['--extension', EasyTestExtension::class];

    public function testItPrintsReportedErrorsOfAFailedTest(): void
    {
        $output = TestCaseRunner::run(AbstractErrorHandlerTestCase::class, self::OPTIONS);

        self::assertSame(1, \substr_count($output, 'Error handler reported the following exceptions:'));
        self::assertStringContainsString(
            "/AbstractErrorHandlerTestCase.php:17\n  code: 42\n  message: some-message\n",
            $output
        );
        self::assertStringContainsString(
            "  comparison failure: \n    diff: \n--- Expected\n+++ Actual\n",
            $output
        );
        self::assertStringContainsString("    expected: 'some-expected-value'\n", $output);
        self::assertStringContainsString("    actual: 'some-actual-value'\n", $output);
        self::assertStringContainsString('another-failure', $output);
        self::assertStringContainsString('Failures: 2', $output);
    }

    public function testItPrintsTheHttpClientExceptionOfAFailedTest(): void
    {
        $output = TestCaseRunner::run(AbstractHttpClientTestCase::class, self::OPTIONS);

        self::assertSame(1, \substr_count($output, 'HTTP client reported the following exception:'));
        self::assertStringContainsString(
            'You should add a response to the TestResponseFactory for the request: GET https://example.com/some-path',
            $output
        );
        self::assertStringContainsString('Failures: 2', $output);
    }

    public function testItRemovesLogRecordsAfterEachTest(): void
    {
        $output = TestCaseRunner::run(AbstractMonologTestCase::class, self::OPTIONS);

        self::assertStringEndsWith('Exit code: 0', $output);
    }

    public function testItSucceedsWhenEasyErrorHandlerIsNotInstalled(): void
    {
        $output = TestCaseRunner::run(
            AbstractHttpClientTestCase::class,
            self::OPTIONS,
            TraceableErrorHandlerInterface::class
        );

        self::assertStringNotContainsString(TraceableErrorHandlerInterface::class, $output);
        self::assertSame(1, \substr_count($output, 'HTTP client reported the following exception:'));
        self::assertStringContainsString('Failures: 2', $output);
    }

    public function testItSucceedsWhenMonologIsNotInstalled(): void
    {
        $output = TestCaseRunner::run(AbstractHttpClientTestCase::class, self::OPTIONS, LogRecord::class);

        self::assertStringNotContainsString(LogRecord::class, $output);
        self::assertStringContainsString('Failures: 2', $output);
    }
}
