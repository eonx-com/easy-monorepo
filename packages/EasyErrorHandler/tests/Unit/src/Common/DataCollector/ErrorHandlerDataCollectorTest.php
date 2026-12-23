<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Common\DataCollector;

use DomainException;
use EonX\EasyErrorHandler\Common\Builder\CodeErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\Builder\TimeErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\DataCollector\ErrorHandlerDataCollector;
use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandler;
use EonX\EasyErrorHandler\Common\ErrorHandler\TraceableErrorHandler;
use EonX\EasyErrorHandler\Common\Factory\ErrorResponseFactory;
use EonX\EasyErrorHandler\Common\Provider\FromIterableErrorReporterProvider;
use EonX\EasyErrorHandler\Common\Reporter\LoggerErrorReporter;
use EonX\EasyErrorHandler\Common\Resolver\ErrorDetailsResolver;
use EonX\EasyErrorHandler\Common\Resolver\ErrorLogLevelResolver;
use EonX\EasyErrorHandler\Common\Strategy\ChainVerboseStrategy;
use EonX\EasyErrorHandler\Tests\Stub\Provider\ErrorResponseBuilderProviderStub;
use EonX\EasyErrorHandler\Tests\Stub\Reporter\PriorityErrorReporterStub;
use EonX\EasyErrorHandler\Tests\Stub\Translator\TranslatorStub;
use LengthException;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ErrorHandlerDataCollectorTest extends TestCase
{
    public function testCollect(): void
    {
        $logger = new NullLogger();
        $logLevelResolver = new ErrorLogLevelResolver();
        $errorHandler = new TraceableErrorHandler(new ErrorHandler(
            new ErrorResponseFactory(),
            [
                new ErrorResponseBuilderProviderStub([
                    new CodeErrorResponseBuilder('some-code', -5),
                    new TimeErrorResponseBuilder('some-time', 7),
                ]),
            ],
            [
                new FromIterableErrorReporterProvider([
                    new LoggerErrorReporter(
                        new ErrorDetailsResolver($logger, new TranslatorStub()),
                        $logLevelResolver,
                        $logger,
                        priority: -3
                    ),
                    new PriorityErrorReporterStub($logLevelResolver, $logger, 'some-name', 9),
                ]),
            ],
            new ChainVerboseStrategy([])
        ));
        $errorHandler->report(new DomainException('Some domain message'));
        $errorHandler->report(new LengthException('Some length message'));
        $sut = new ErrorHandlerDataCollector($errorHandler);

        $sut->collect(new Request(), new Response());

        self::assertSame([
            CodeErrorResponseBuilder::class => ['class' => CodeErrorResponseBuilder::class, 'priority' => -5],
            TimeErrorResponseBuilder::class => ['class' => TimeErrorResponseBuilder::class, 'priority' => 7],
        ], $sut->getBuilders());
        self::assertSame([
            LoggerErrorReporter::class => ['class' => LoggerErrorReporter::class, 'priority' => -3],
            PriorityErrorReporterStub::class => ['class' => PriorityErrorReporterStub::class, 'priority' => 9],
        ], $sut->getReporters());
        self::assertSame([
            DomainException::class => ['class' => DomainException::class, 'message' => 'Some domain message'],
            LengthException::class => ['class' => LengthException::class, 'message' => 'Some length message'],
        ], $sut->getReportedErrors());
    }
}
