<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Bugsnag\Configurator;

use Bugsnag\Client;
use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyErrorHandler\Tests\Fixture\App\Recorder\ReportRecorder;
use EonX\EasyErrorHandler\Tests\Stub\Exception\BaseExceptionStub;
use EonX\EasyErrorHandler\Tests\Stub\Exception\SeverityAwareExceptionStub;
use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;

final class SeverityClientConfiguratorTest extends AbstractApplicationTestCase
{
    /**
     * @see testConfigure
     */
    public static function provideConfigureData(): iterable
    {
        yield 'Error by default' => [
            'throwable' => new Exception('Some message'),
            'expectedSeverity' => 'error',
        ];

        yield 'Warning log level' => [
            'throwable' => new BaseExceptionStub('Some message')
                ->setWarningLogLevel(),
            'expectedSeverity' => 'warning',
        ];

        yield 'Info log level' => [
            'throwable' => new BaseExceptionStub('Some message')
                ->setInfoLogLevel(),
            'expectedSeverity' => 'info',
        ];

        yield 'Severity of exception' => [
            'throwable' => new SeverityAwareExceptionStub('Some message'),
            'expectedSeverity' => 'info',
        ];
    }

    #[DataProvider('provideConfigureData')]
    public function testConfigure(Throwable $throwable, string $expectedSeverity): void
    {
        self::bootKernel(['environment' => 'with_easy_bugsnag']);

        self::getService(ErrorHandlerInterface::class)->report($throwable);
        self::getService(Client::class)->flush();

        $reports = self::getService(ReportRecorder::class)->getReports();
        self::assertSame([$expectedSeverity], \array_column($reports, 'severity'));
    }

    public function testConfigureDoesNotChangeReportWithoutThrowable(): void
    {
        self::bootKernel(['environment' => 'with_easy_bugsnag']);
        $client = self::getService(Client::class);

        $client->notifyError('Some error name', 'Some error message');
        $client->flush();

        $reports = self::getService(ReportRecorder::class)->getReports();
        self::assertSame(['warning'], \array_column($reports, 'severity'));
    }
}
