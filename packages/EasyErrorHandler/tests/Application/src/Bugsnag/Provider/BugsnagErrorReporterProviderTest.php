<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Bugsnag\Provider;

use Bugsnag\Client;
use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyErrorHandler\Tests\Fixture\App\Recorder\ReportRecorder;
use EonX\EasyErrorHandler\Tests\Stub\Exception\BaseExceptionStub;
use OverflowException;
use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;
use UnderflowException;

final class BugsnagErrorReporterProviderTest extends AbstractApplicationTestCase
{
    /**
     * @see testGetReporters
     */
    public static function provideGetReportersData(): iterable
    {
        yield 'Log level equal to threshold' => [
            'throwable' => new BaseExceptionStub('Some message')
                ->setInfoLogLevel(),
            'expectedReports' => 1,
        ];

        yield 'Log level below threshold' => [
            'throwable' => new BaseExceptionStub('Some message')
                ->setDebugLogLevel(),
            'expectedReports' => 0,
        ];

        yield 'Exception ignored by config' => [
            'throwable' => new OverflowException('Some message'),
            'expectedReports' => 0,
        ];

        yield 'Exception ignored by custom ignorer' => [
            'throwable' => new UnderflowException('Some message'),
            'expectedReports' => 0,
        ];
    }

    #[DataProvider('provideGetReportersData')]
    public function testGetReporters(Throwable $throwable, int $expectedReports): void
    {
        self::bootKernel(['environment' => 'with_easy_bugsnag']);

        self::getService(ErrorHandlerInterface::class)->report($throwable);
        self::getService(Client::class)->flush();

        self::assertCount($expectedReports, self::getService(ReportRecorder::class)->getReports());
    }
}
