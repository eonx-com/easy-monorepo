<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\PhpUnit\Extension;

use EonX\EasyErrorHandler\Common\ErrorHandler\TraceableErrorHandlerInterface;
use EonX\EasyTest\PhpUnit\Extension\EasyTestExtension;
use EonX\EasyTest\Tests\Fixture\PhpUnit\AbstractErrorHandlerTestCase;
use EonX\EasyTest\Tests\Fixture\PhpUnit\AbstractHttpClientTestCase;
use EonX\EasyTest\Tests\Fixture\PhpUnit\AbstractMonologTestCase;
use EonX\EasyTest\Tests\Fixture\Runner\ScriptRunner;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class EasyTestExtensionTest extends TestCase
{
    private const string SCRIPT = <<<'PHP'
        EonX\EasyTest\Tests\Fixture\Autoloader\ClassHidingAutoloader::hide(%s);
        $exitCode = (new PHPUnit\TextUI\Application())->run([
            'phpunit',
            '--colors=never',
            '--do-not-cache-result',
            '--no-configuration',
            '--extension',
            %s,
            %s,
        ]);
        echo 'Exit code: ' . $exitCode;
        PHP;

    public function testItPrintsReportedErrorsOfAFailedTest(): void
    {
        $output = self::runTestCase(AbstractErrorHandlerTestCase::class);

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
        $output = self::runTestCase(AbstractHttpClientTestCase::class);

        self::assertSame(1, \substr_count($output, 'HTTP client reported the following exception:'));
        self::assertStringContainsString(
            'You should add a response to the TestResponseFactory for the request: GET https://example.com/some-path',
            $output
        );
        self::assertStringNotContainsString('URL path for', $output);
        self::assertStringContainsString('Failures: 3', $output);
    }

    public function testItRemovesLogRecordsAfterEachTest(): void
    {
        $output = self::runTestCase(AbstractMonologTestCase::class);

        self::assertStringEndsWith('Exit code: 0', $output);
    }

    public function testItSucceedsWhenEasyErrorHandlerIsNotInstalled(): void
    {
        $output = self::runTestCase(AbstractHttpClientTestCase::class, TraceableErrorHandlerInterface::class);

        self::assertStringNotContainsString(TraceableErrorHandlerInterface::class, $output);
        self::assertSame(1, \substr_count($output, 'HTTP client reported the following exception:'));
        self::assertStringContainsString('Failures: 3', $output);
    }

    public function testItSucceedsWhenMonologIsNotInstalled(): void
    {
        $output = self::runTestCase(AbstractHttpClientTestCase::class, LogRecord::class);

        self::assertStringNotContainsString(LogRecord::class, $output);
        self::assertStringContainsString('Failures: 3', $output);
    }

    /**
     * @param class-string<\PHPUnit\Framework\TestCase> $testCaseClass
     */
    private static function runTestCase(string $testCaseClass, string $hiddenClass = ''): string
    {
        $filesystem = new Filesystem();
        $directory = \sprintf('%s/easy_test_%s', \sys_get_temp_dir(), \bin2hex(\random_bytes(8)));
        $testFile = $directory . '/SomeTest.php';
        $filesystem->dumpFile(
            $testFile,
            \sprintf('<?php final class SomeTest extends \\%s {}', $testCaseClass)
        );

        try {
            return ScriptRunner::run(\sprintf(
                self::SCRIPT,
                \var_export($hiddenClass, true),
                \var_export(EasyTestExtension::class, true),
                \var_export($testFile, true)
            ));
        } finally {
            $filesystem->remove($directory);
        }
    }
}
