<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Common\Trait;

use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyTest\EasyErrorHandler\ErrorHandler\TraceableErrorHandlerStub;
use EonX\EasyTest\EasyErrorHandler\Trait\EasyErrorHandlerAssertionTrait;
use EonX\EasyTest\Tests\Unit\AbstractApplicationTestCase;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class EasyErrorHandlerAssertionTraitTest extends AbstractApplicationTestCase
{
    use EasyErrorHandlerAssertionTrait;

    /**
     * @see testAssertErrorHandlerReportedErrorFails
     */
    public static function provideNotReportedErrorCodes(): iterable
    {
        yield 'zero' => [
            'reportedErrorCodes' => [],
            'errorCode' => 0,
            'expectedMessage' => 'Error code 0 is not allowed to be asserted.',
        ];

        yield 'nothing is reported' => [
            'reportedErrorCodes' => [],
            'errorCode' => 1,
            'expectedMessage' => 'There is no "1" error code in reported errors. No reported errors.',
        ];

        yield 'other codes are reported' => [
            'reportedErrorCodes' => [2, 3],
            'errorCode' => 1,
            'expectedMessage' => 'There is no "1" error code in reported errors. Not reported errors: 2, 3.',
        ];
    }

    #[DataProvider('provideNotReportedErrorCodes')]
    public function testAssertErrorHandlerReportedErrorFails(
        array $reportedErrorCodes,
        int $errorCode,
        string $expectedMessage,
    ): void {
        self::reportErrors(...$reportedErrorCodes);

        try {
            self::assertErrorHandlerReportedError($errorCode);
        } catch (AssertionFailedError $exception) {
        }

        $this->setUpEasyErrorHandler();
        self::assertSame($expectedMessage, isset($exception) ? $exception->getMessage() : null);
    }

    public function testAssertErrorHandlerReportedErrorFailsWhenTheCodeIsAssertedTooOften(): void
    {
        self::reportErrors(1);
        self::assertErrorHandlerReportedError(1);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('There is no "1" error code in reported errors. No reported errors.');

        self::assertErrorHandlerReportedError(1);
    }

    public function testAssertErrorHandlerReportedErrorSucceeds(): void
    {
        self::reportErrors(1, 2, 1);

        self::assertErrorHandlerReportedError(1);
        self::assertErrorHandlerReportedError(2);
        self::assertErrorHandlerReportedError(1);
        self::assertErrorHandlerReportedError();
        $this->tearDownEasyErrorHandler();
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

    public function testTearDownEasyErrorHandlerIgnoresErrorsWithoutACode(): void
    {
        self::reportErrors(0);

        $this->tearDownEasyErrorHandler();

        $reportedErrors = TraceableErrorHandlerStub::getAllReportedErrors();
        $this->setUpEasyErrorHandler();
        self::assertCount(1, $reportedErrors);
    }

    private static function reportErrors(int ...$codes): void
    {
        $errorHandler = self::getService(ErrorHandlerInterface::class);

        foreach ($codes as $code) {
            $errorHandler->report(new RuntimeException('some-message', $code));
        }
    }
}
