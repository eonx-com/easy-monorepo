<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Bugsnag\Configurator;

use Bugsnag\Client;
use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyErrorHandler\Tests\Fixture\App\Recorder\ReportRecorder;
use EonX\EasyErrorHandler\Tests\Stub\Exception\BaseExceptionStub;
use EonX\EasyErrorHandler\Tests\Stub\Exception\SeverityAwareExceptionStub;
use LengthException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Throwable;

final class UnhandledClientConfiguratorTest extends AbstractApplicationTestCase
{
    /**
     * @see testConfigure
     */
    public static function provideConfigureData(): iterable
    {
        yield 'Unexpected exception is unhandled' => [
            'throwable' => new RuntimeException('Some message'),
            'expectedUnhandled' => true,
        ];

        yield 'Configured exception is handled' => [
            'throwable' => new LengthException('Some message'),
            'expectedUnhandled' => false,
        ];

        yield 'Base exception is handled' => [
            'throwable' => new BaseExceptionStub('Some message'),
            'expectedUnhandled' => false,
        ];

        yield 'Exception with package interface is handled' => [
            'throwable' => new SeverityAwareExceptionStub('Some message'),
            'expectedUnhandled' => false,
        ];
    }

    #[DataProvider('provideConfigureData')]
    public function testConfigure(Throwable $throwable, bool $expectedUnhandled): void
    {
        self::bootKernel(['environment' => 'with_easy_bugsnag']);

        self::getService(ErrorHandlerInterface::class)->report($throwable);
        self::getService(Client::class)->flush();

        $reports = self::getService(ReportRecorder::class)->getReports();
        self::assertSame([$expectedUnhandled], \array_column($reports, 'unhandled'));
    }

    public function testConfigureDoesNotChangeReportWithoutThrowable(): void
    {
        self::bootKernel(['environment' => 'with_easy_bugsnag']);
        $client = self::getService(Client::class);

        $client->notifyError('Some error name', 'Some error message');
        $client->flush();

        $reports = self::getService(ReportRecorder::class)->getReports();
        self::assertSame([false], \array_column($reports, 'unhandled'));
    }
}
