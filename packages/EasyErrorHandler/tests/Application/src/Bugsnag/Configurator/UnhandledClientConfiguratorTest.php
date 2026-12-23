<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Bugsnag\Configurator;

use Bugsnag\Client;
use EonX\EasyErrorHandler\Common\Exception\LogLevelAwareExceptionInterface;
use EonX\EasyErrorHandler\Common\Exception\LogLevelAwareExceptionTrait;
use EonX\EasyErrorHandler\Common\Exception\StatusCodeAwareExceptionInterface;
use EonX\EasyErrorHandler\Common\Exception\StatusCodeAwareExceptionTrait;
use EonX\EasyErrorHandler\Common\Exception\SubCodeAwareExceptionInterface;
use EonX\EasyErrorHandler\Common\Exception\SubCodeAwareExceptionTrait;
use EonX\EasyErrorHandler\Common\Exception\TranslatableExceptionInterface;
use EonX\EasyErrorHandler\Common\Exception\TranslatableExceptionTrait;
use EonX\EasyErrorHandler\Common\Exception\WithErrorListExceptionInterface;
use EonX\EasyErrorHandler\Common\Exception\WithErrorListExceptionTrait;
use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyErrorHandler\Tests\Fixture\App\Recorder\ReportRecorder;
use EonX\EasyErrorHandler\Tests\Stub\Exception\BaseExceptionStub;
use EonX\EasyErrorHandler\Tests\Stub\Exception\SeverityAwareExceptionStub;
use Exception;
use LengthException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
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

        yield 'Exception with severity is handled' => [
            'throwable' => new SeverityAwareExceptionStub('Some message'),
            'expectedUnhandled' => false,
        ];

        yield 'Exception with log level is handled' => [
            'throwable' => new class ('Some message') extends Exception implements LogLevelAwareExceptionInterface {
                use LogLevelAwareExceptionTrait;
            },
            'expectedUnhandled' => false,
        ];

        yield 'Exception with status code is handled' => [
            'throwable' => new class ('Some message') extends Exception implements StatusCodeAwareExceptionInterface {
                use StatusCodeAwareExceptionTrait;
            },
            'expectedUnhandled' => false,
        ];

        yield 'Exception with sub code is handled' => [
            'throwable' => new class ('Some message') extends Exception implements SubCodeAwareExceptionInterface {
                use SubCodeAwareExceptionTrait;
            },
            'expectedUnhandled' => false,
        ];

        yield 'Exception with translatable message is handled' => [
            'throwable' => new class ('Some message') extends Exception implements TranslatableExceptionInterface {
                use TranslatableExceptionTrait;
            },
            'expectedUnhandled' => false,
        ];

        yield 'Exception with error list is handled' => [
            'throwable' => new class ('Some message') extends Exception implements WithErrorListExceptionInterface {
                use WithErrorListExceptionTrait;
            },
            'expectedUnhandled' => false,
        ];

        yield 'HTTP exception is handled' => [
            'throwable' => new ServiceUnavailableHttpException(null, 'Some message'),
            'expectedUnhandled' => false,
        ];
    }

    #[DataProvider('provideConfigureData')]
    public function testConfigure(Throwable $throwable, bool $expectedUnhandled): void
    {
        self::bootKernel(['environment' => 'with_easy_bugsnag']);
        $client = self::getService(Client::class);

        $client->notifyException($throwable);
        $client->flush();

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
