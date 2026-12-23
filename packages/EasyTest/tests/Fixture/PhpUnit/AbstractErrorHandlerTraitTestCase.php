<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\PhpUnit;

use EonX\EasyTest\EasyErrorHandler\ErrorHandler\TraceableErrorHandlerStub;
use EonX\EasyTest\EasyErrorHandler\Trait\EasyErrorHandlerAssertionTrait;
use EonX\EasyTest\Tests\Fixture\ErrorHandler\FormatUnawareErrorHandler;
use PHPUnit\Framework\TestCase;
use RuntimeException;

abstract class AbstractErrorHandlerTraitTestCase extends TestCase
{
    use EasyErrorHandlerAssertionTrait;

    public function testFirstDoesNotAssertTheReportedError(): void
    {
        $errorHandler = new TraceableErrorHandlerStub(new FormatUnawareErrorHandler());
        $errorHandler->report(new RuntimeException('some-message', 42));

        self::assertCount(1, TraceableErrorHandlerStub::getAllReportedErrors());
    }

    public function testSecondHasNoReportedErrors(): void
    {
        self::assertSame([], TraceableErrorHandlerStub::getAllReportedErrors());
    }
}
