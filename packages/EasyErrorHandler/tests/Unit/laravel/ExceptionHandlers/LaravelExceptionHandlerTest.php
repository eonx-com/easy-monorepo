<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Laravel\ExceptionHandlers;

use Carbon\Carbon;
use EonX\EasyErrorHandler\Tests\Fixture\Autoloader\NamespaceHidingAutoloader;
use EonX\EasyErrorHandler\Tests\Unit\Laravel\AbstractLaravelTestCase;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class LaravelExceptionHandlerTest extends AbstractLaravelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-01-02T03:04:05Z');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function testRenderWithDefaultConfig(): void
    {
        $sut = $this->getApplication(useCustomResponseKeys: false)
            ->make(ExceptionHandler::class);

        $response = $sut->render(new Request(), new RuntimeException('Some message', 12));

        self::assertSame(500, $response->getStatusCode());
        self::assertSame(
            '{"code":12,"message":"Oops, something went wrong.","time":"2026-01-02T03:04:05Z"}',
            $response->getContent()
        );
    }

    public function testRenderWithoutDefaultBuilders(): void
    {
        $sut = $this->getApplication(['easy-error-handler' => ['use_default_builders' => false]])
            ->make(ExceptionHandler::class);

        $response = $sut->render(new Request(), new NotFoundHttpException());

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('[]', $response->getContent());
    }

    public function testReportWithDefaultConfig(): void
    {
        $throwable = new RuntimeException('Some message');
        $sut = $this->getApplication()
            ->make(ExceptionHandler::class);

        $sut->report($throwable);
        $sut->report($throwable);

        $records = $this->getLogger()
            ->getErrorHandlerRecords();
        self::assertSame(['error', 'error'], \array_column($records, 'level'));
        self::assertSame(['Some message', 'Some message'], \array_column($records, 'message'));
        $reports = $this->getBugsnagReports();
        self::assertCount(2, $reports);
        self::assertSame(RuntimeException::class, $reports[0]['exceptions'][0]['errorClass']);
        self::assertSame('Some message', $reports[0]['exceptions'][0]['message']);
    }

    public function testReportWithIgnoredExceptions(): void
    {
        $sut = $this->getApplication([
            'easy-error-handler' => [
                'ignored_exceptions' => [RuntimeException::class],
            ],
        ])->make(ExceptionHandler::class);

        $sut->report(new RuntimeException('Some message'));

        self::assertSame([], $this->getLogger()->getErrorHandlerRecords());
        self::assertSame([], $this->getBugsnagReports());
    }

    #[RunInSeparateProcess]
    public function testReportWithoutBugsnagInstalled(): void
    {
        NamespaceHidingAutoloader::hide('Bugsnag\\');
        $sut = $this->getApplication()
            ->make(ExceptionHandler::class);

        $sut->report(new RuntimeException('Some message'));

        self::assertCount(1, $this->getLogger()->getErrorHandlerRecords());
    }

    public function testReportWithoutBugsnagIntegration(): void
    {
        $sut = $this->getApplication(['easy-error-handler' => ['bugsnag' => ['enabled' => false]]])
            ->make(ExceptionHandler::class);

        $sut->report(new RuntimeException('Some message'));

        self::assertCount(1, $this->getLogger()->getErrorHandlerRecords());
        self::assertSame([], $this->getBugsnagReports());
    }

    public function testReportWithoutDefaultReporters(): void
    {
        $sut = $this->getApplication(['easy-error-handler' => ['use_default_reporters' => false]])
            ->make(ExceptionHandler::class);

        $sut->report(new RuntimeException('Some message'));

        self::assertSame([], $this->getLogger()->getErrorHandlerRecords());
        self::assertCount(1, $this->getBugsnagReports());
    }

    public function testShouldReport(): void
    {
        $sut = $this->getApplication()
            ->make(ExceptionHandler::class);

        $result = $sut->shouldReport(new RuntimeException('Some message'));

        self::assertTrue($result);
    }
}
