<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Bugsnag\Configurator;

use Bugsnag\Client;
use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyErrorHandler\Tests\Fixture\App\Recorder\ReportRecorder;
use EonX\EasyErrorHandler\Tests\Stub\Exception\BaseExceptionStub;
use Exception;

final class ErrorDetailsClientConfiguratorTest extends AbstractApplicationTestCase
{
    public function testConfigure(): void
    {
        self::bootKernel(['environment' => 'with_easy_bugsnag']);
        $throwable = new BaseExceptionStub('some.exception_message', 12, new Exception('Some previous message'))
            ->setMessageParams(['%param%' => 'some-param'])
            ->setSubCode(34);

        self::getService(ErrorHandlerInterface::class)->report($throwable);
        self::getService(Client::class)->flush();

        $reports = self::getService(ReportRecorder::class)->getReports();
        self::assertCount(1, $reports);
        self::assertSame('Un message interne avec some-param', $reports[0]['exceptions'][0]['message']);
        $error = $reports[0]['metaData']['error'];
        self::assertSame(BaseExceptionStub::class, $error['class']);
        self::assertSame(12, $error['code']);
        self::assertSame('some.exception_message', $error['message']);
        self::assertSame(34, $error['sub_code']);
        self::assertSame('Some previous message', $error['previous_1']['message']);
    }

    public function testConfigureDoesNotChangeReportWithoutThrowable(): void
    {
        self::bootKernel(['environment' => 'with_easy_bugsnag']);
        $client = self::getService(Client::class);

        $client->notifyError('Some error name', 'Some error message');
        $client->flush();

        $reports = self::getService(ReportRecorder::class)->getReports();
        self::assertCount(1, $reports);
        self::assertSame('Some error message', $reports[0]['exceptions'][0]['message']);
        self::assertArrayNotHasKey('error', $reports[0]['metaData']);
    }
}
