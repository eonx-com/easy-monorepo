<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Common\ErrorHandler;

use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyErrorHandler\Common\Exception\RetryableException;
use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use Exception;
use PHPUnit\Framework\Attributes\TestWith;

final class ErrorHandlerTest extends AbstractApplicationTestCase
{
    #[TestWith(['report_options', 1])]
    #[TestWith(['test', 0])]
    public function testReportRetryableExceptionAttempt(string $environment, int $expectedReports): void
    {
        self::bootKernel(['environment' => $environment]);
        $sut = self::getService(ErrorHandlerInterface::class);

        $sut->report(RetryableException::fromThrowable(new Exception('Some message'), true));

        self::assertCount($expectedReports, self::getLogger()->getErrorHandlerRecords());
    }

    #[TestWith(['report_options', 1])]
    #[TestWith(['test', 2])]
    public function testReportSameExceptionTwice(string $environment, int $expectedReports): void
    {
        self::bootKernel(['environment' => $environment]);
        $throwable = new Exception('Some message');
        $sut = self::getService(ErrorHandlerInterface::class);

        $sut->report($throwable);
        $sut->report($throwable);

        self::assertCount($expectedReports, self::getLogger()->getErrorHandlerRecords());
    }

    public function testReportUsesCustomReportersInPriorityOrder(): void
    {
        self::bootKernel(['environment' => 'custom_providers']);
        $sut = self::getService(ErrorHandlerInterface::class);

        $sut->report(new Exception('Some message'));

        self::assertSame(['Early', 'Some message', 'Late'], \array_column(self::getLogger()->getRecords(), 'message'));
    }
}
