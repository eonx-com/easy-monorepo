<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Common\Trait;

use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyTest\EasyErrorHandler\ErrorHandler\TraceableErrorHandlerStub;
use EonX\EasyTest\EasyErrorHandler\Trait\EasyErrorHandlerAssertionTrait;
use EonX\EasyTest\Tests\Fixture\PhpUnit\AbstractErrorHandlerTraitTestCase;
use EonX\EasyTest\Tests\Fixture\Runner\TestCaseRunner;
use EonX\EasyTest\Tests\Unit\AbstractSymfonyTestCase;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class EasyErrorHandlerAssertionTraitTest extends AbstractSymfonyTestCase
{
    use EasyErrorHandlerAssertionTrait;

    /**
     * @see testAssertErrorHandlerReportedErrorFails
     */
    public static function provideNotReportedErrorCodes(): iterable
    {
        yield 'zero' => [
            'errorCode' => 0,
            'expectedMessage' => 'Error code 0 is not allowed to be asserted.',
        ];

        yield 'nothing is reported' => [
            'errorCode' => 1,
            'expectedMessage' => 'There is no "1" error code in reported errors.',
        ];

    }

    #[DataProvider('provideNotReportedErrorCodes')]
    public function testAssertErrorHandlerReportedErrorFails(
        int $errorCode,
        string $expectedMessage,
    ): void {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage($expectedMessage);

        self::assertErrorHandlerReportedError($errorCode);
    }

    public function testAssertErrorHandlerReportedErrorFailsAndShowsOtherReportedCodes(): void
    {
        self::reportErrors(2, 3);

        try {
            self::assertErrorHandlerReportedError(1);
        } catch (AssertionFailedError $exception) {
        }

        $this->setUpEasyErrorHandler();
        $message = isset($exception) ? $exception->getMessage() : '';
        self::assertStringStartsWith('There is no "1" error code in reported errors.', $message);
        self::assertStringContainsString('2, 3', $message);
    }

    public function testAssertErrorHandlerReportedErrorFailsWhenTheCodeIsAssertedTooOften(): void
    {
        self::reportErrors(1);
        self::assertErrorHandlerReportedError(1);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('There is no "1" error code in reported errors.');

        self::assertErrorHandlerReportedError(1);
    }

    public function testAssertErrorHandlerReportedErrorSucceeds(): void
    {
        self::reportErrors(1, 2, 1);

        self::assertErrorHandlerReportedError(1);
        self::assertErrorHandlerReportedError(2);
        self::assertErrorHandlerReportedError(1);
        $this->tearDownEasyErrorHandler();
    }

    public function testAssertErrorHandlerReportedErrorSucceedsWithoutACode(): void
    {
        self::reportErrors(1);

        self::assertErrorHandlerReportedError();

        $reportedErrors = TraceableErrorHandlerStub::getAllReportedErrors();
        $this->setUpEasyErrorHandler();
        self::assertCount(1, $reportedErrors);
    }

    public function testPhpUnitCallsTheHooksOfTheTrait(): void
    {
        $output = TestCaseRunner::run(AbstractErrorHandlerTraitTestCase::class);

        self::assertStringContainsString('SomeTest::testFirstDoesNotAssertTheReportedError', $output);
        self::assertStringContainsString('Not all reported errors were asserted: 42.', $output);
        self::assertStringContainsString('Failures: 1', $output);
    }

    public function testSetUpEasyErrorHandlerRemovesErrorsOfThePreviousTest(): void
    {
        self::reportErrors(1);

        $this->setUpEasyErrorHandler();

        self::assertSame([], TraceableErrorHandlerStub::getAllReportedErrors());
        $this->tearDownEasyErrorHandler();
    }

    public function testTearDownEasyErrorHandlerFailsWhenAReportedErrorIsNotAsserted(): void
    {
        self::reportErrors(1, 2, 3);
        self::assertErrorHandlerReportedError(2);

        try {
            $this->tearDownEasyErrorHandler();
        } catch (AssertionFailedError $exception) {
        }

        $this->setUpEasyErrorHandler();
        self::assertStringStartsWith(
            'Not all reported errors were asserted: 1, 3.',
            isset($exception) ? $exception->getMessage() : ''
        );
    }

    private static function reportErrors(int ...$codes): void
    {
        $errorHandler = self::getService(ErrorHandlerInterface::class);

        foreach ($codes as $code) {
            $errorHandler->report(new RuntimeException('some-message', $code));
        }
    }
}
