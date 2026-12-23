<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\EasyErrorHandler\Stub;

use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyErrorHandler\Common\ErrorHandler\TraceableErrorHandlerInterface;
use EonX\EasyTest\EasyErrorHandler\ErrorHandler\TraceableErrorHandlerStub;
use EonX\EasyTest\Tests\Fixture\ErrorHandler\FormatUnawareErrorHandler;
use EonX\EasyTest\Tests\Unit\AbstractApplicationTestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;

final class TraceableErrorHandlerStubTest extends AbstractApplicationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        TraceableErrorHandlerStub::reset();
    }

    protected function tearDown(): void
    {
        TraceableErrorHandlerStub::reset();

        parent::tearDown();
    }

    public function testItKeepsErrorsOfAnotherContainer(): void
    {
        $exception = new RuntimeException('some-message');
        $errorHandler = self::getService(ErrorHandlerInterface::class);
        $errorHandler->report($exception);
        $response = $errorHandler->render(new Request(), $exception);

        self::ensureKernelShutdown();
        $newErrorHandler = self::getService(TraceableErrorHandlerInterface::class);

        self::assertSame([], $newErrorHandler->getReportedErrors());
        self::assertSame([], $newErrorHandler->getRenderedErrorResponses());
        self::assertSame([$exception], TraceableErrorHandlerStub::getAllReportedErrors());
        self::assertSame([$response], TraceableErrorHandlerStub::getAllRenderedErrors());
    }

    public function testItPassesCallsToTheDecoratedErrorHandler(): void
    {
        $exception = new RuntimeException('some-message');
        $decorated = new FormatUnawareErrorHandler();
        $sut = new TraceableErrorHandlerStub($decorated);

        $sut->report($exception);
        $response = $sut->render(new Request(), $exception);

        self::assertSame('some-message', $response->getContent());
        self::assertSame([$response], $sut->getRenderedErrorResponses());
        self::assertSame([$exception], $sut->getReportedErrors());
        self::assertSame($decorated->getBuilders(), $sut->getBuilders());
        self::assertSame($decorated->getReporters(), $sut->getReporters());
        self::assertTrue($sut->isVerbose());
    }

    public function testResetRemovesAllErrors(): void
    {
        $exception = new RuntimeException('some-message');
        $sut = new TraceableErrorHandlerStub(new FormatUnawareErrorHandler());
        $sut->report($exception);
        $sut->render(new Request(), $exception);

        TraceableErrorHandlerStub::reset();

        self::assertSame([], TraceableErrorHandlerStub::getAllReportedErrors());
        self::assertSame([], TraceableErrorHandlerStub::getAllRenderedErrors());
    }

    public function testSupportsFormatAsksAFormatAwareErrorHandler(): void
    {
        $htmlRequest = new Request();
        $htmlRequest->setRequestFormat('html');
        $jsonRequest = new Request();
        $jsonRequest->setRequestFormat('json');
        $sut = self::getService(TraceableErrorHandlerInterface::class);
        self::assertInstanceOf(TraceableErrorHandlerStub::class, $sut);

        self::assertFalse($sut->supportsFormat($htmlRequest));
        self::assertTrue($sut->supportsFormat($jsonRequest));
    }

    public function testSupportsFormatReturnsFalseForAFormatUnawareErrorHandler(): void
    {
        $request = new Request();
        $request->setRequestFormat('json');
        $sut = new TraceableErrorHandlerStub(new FormatUnawareErrorHandler());

        self::assertFalse($sut->supportsFormat($request));
    }
}
