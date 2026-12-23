<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Common\DataCollector;

use EonX\EasyErrorHandler\Common\Builder\CodeErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\DataCollector\ErrorHandlerDataCollector;
use EonX\EasyErrorHandler\Common\Reporter\LoggerErrorReporter;
use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyErrorHandler\Tests\Stub\Exception\BaseExceptionStub;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

final class ErrorHandlerDataCollectorTest extends AbstractApplicationTestCase
{
    /**
     * @see testCollect
     */
    public static function provideCollectData(): iterable
    {
        yield 'Exception' => [
            'uri' => '/failures/unexpected',
            'expectedReportedErrors' => [
                RuntimeException::class => [
                    'class' => RuntimeException::class,
                    'message' => 'Some internal message',
                ],
            ],
        ];

        yield 'Translatable exception' => [
            'uri' => '/failures/translatable',
            'expectedReportedErrors' => [
                BaseExceptionStub::class => [
                    'class' => BaseExceptionStub::class,
                    'message' => 'some.exception_message',
                    'messageParams' => ['%param%' => 'some-param'],
                    'userMessage' => 'some.user_message',
                    'userMessageParams' => ['%param%' => 'some-user-param'],
                ],
            ],
        ];
    }

    #[DataProvider('provideCollectData')]
    public function testCollect(string $uri, array $expectedReportedErrors): void
    {
        self::bootKernel(['environment' => 'profiler', 'debug' => true]);

        $response = self::request($uri);

        $dataCollector = self::loadDataCollector($response);
        self::assertSame($expectedReportedErrors, $dataCollector->getReportedErrors());
        self::assertSame([
            LoggerErrorReporter::class => ['class' => LoggerErrorReporter::class, 'priority' => 0],
        ], $dataCollector->getReporters());
        self::assertCount(9, $dataCollector->getBuilders());
        self::assertSame(
            ['class' => CodeErrorResponseBuilder::class, 'priority' => 0],
            $dataCollector->getBuilders()[CodeErrorResponseBuilder::class] ?? null
        );
        $renderedErrorResponses = $dataCollector->getRenderedErrorResponses();
        self::assertCount(1, $renderedErrorResponses);
        self::assertSame($response->getContent(), $renderedErrorResponses[0]->getContent());
    }

    public function testCollectDoesNothingWithoutDebug(): void
    {
        self::bootKernel(['environment' => 'profiler', 'debug' => false]);

        $response = self::request('/failures/unexpected');

        $dataCollector = self::loadDataCollector($response);
        self::assertSame([], $dataCollector->getBuilders());
        self::assertSame([], $dataCollector->getRenderedErrorResponses());
        self::assertSame([], $dataCollector->getReportedErrors());
        self::assertSame([], $dataCollector->getReporters());
    }

    private static function loadDataCollector(Response $response): ErrorHandlerDataCollector
    {
        /** @var \Symfony\Component\HttpKernel\Profiler\Profiler $profiler */
        $profiler = self::getService('profiler');
        $profile = $profiler->loadProfileFromResponse($response);
        self::assertNotNull($profile);
        $dataCollector = $profile->getCollector(ErrorHandlerDataCollector::class);
        self::assertInstanceOf(ErrorHandlerDataCollector::class, $dataCollector);

        return $dataCollector;
    }
}
