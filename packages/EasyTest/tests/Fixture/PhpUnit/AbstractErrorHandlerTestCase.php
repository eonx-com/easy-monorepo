<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\PhpUnit;

use EonX\EasyTest\EasyErrorHandler\ErrorHandler\TraceableErrorHandlerStub;
use EonX\EasyTest\Tests\Fixture\ErrorHandler\FormatUnawareErrorHandler;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

abstract class AbstractErrorHandlerTestCase extends TestCase
{
    public function testFirstFailsAfterErrorsWereReported(): void
    {
        $errorHandler = new TraceableErrorHandlerStub(new FormatUnawareErrorHandler());
        $errorHandler->report(new RuntimeException('some-message', 42));

        try {
            self::assertSame('some-expected-value', 'some-actual-value');
        } catch (ExpectationFailedException $exception) {
            $errorHandler->report($exception);
        }

        self::fail('some-failure');
    }

    public function testSecondFailsWithoutReportedErrors(): void
    {
        self::assertSame([], TraceableErrorHandlerStub::getAllReportedErrors());

        self::fail('another-failure');
    }
}
