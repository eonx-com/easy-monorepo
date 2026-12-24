<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application\Aws\HttpHandler;

use Bref\Context\Context;
use EonX\EasyServerless\Aws\Helper\LambdaContextHelper;
use EonX\EasyServerless\Aws\HttpHandler\SymfonyHttpHandler;
use EonX\EasyServerless\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyServerless\Tests\Fixture\App\Checker\SomeHealthChecker;
use EonX\EasyServerless\Tests\Fixture\App\Listener\TerminateListener;
use EonX\EasyServerless\Tests\Fixture\App\Listener\ThrowableListener;
use EonX\EasyServerless\Tests\Fixture\Factory\HeaderHttpMessageFactory;
use EonX\EasyServerless\Tests\Fixture\Transformer\PathEventTransformer;
use Monolog\Handler\TestHandler;
use RuntimeException;

final class SymfonyHttpHandlerTest extends AbstractApplicationTestCase
{
    public function testAfterInvokeDoesNotTerminateKernelForRequestThatFailed(): void
    {
        self::handleHttpEvent('/cookies');
        self::getService(ThrowableListener::class)->failWith(new RuntimeException('Some failure'));
        $throwable = null;

        try {
            self::handleHttpEvent('/pagination');
        } catch (RuntimeException $throwable) {
        }

        self::getService(SymfonyHttpHandler::class)->afterInvoke();
        self::assertSame('Some failure', $throwable?->getMessage());
        self::assertSame([], self::getService(TerminateListener::class)->getTerminatedPaths());
    }

    public function testAfterInvokeDoesNotTerminateKernelWithoutHttpRequest(): void
    {
        $sut = self::getService(SymfonyHttpHandler::class);
        $sut->handle(['warmer' => true], Context::fake());

        $sut->afterInvoke();

        self::assertSame([], self::getService(TerminateListener::class)->getTerminatedPaths());
    }

    public function testAfterInvokeTerminatesKernelForEachRequest(): void
    {
        $sut = self::getService(SymfonyHttpHandler::class);
        self::handleHttpEvent('/cookies');
        $sut->afterInvoke();
        self::handleHttpEvent('/pagination');

        $sut->afterInvoke();

        self::assertSame(
            ['/cookies', '/pagination'],
            self::getService(TerminateListener::class)->getTerminatedPaths()
        );
    }

    public function testHandleDoesNotTerminateKernel(): void
    {
        self::handleHttpEvent('/cookies');

        self::assertSame([], self::getService(TerminateListener::class)->getTerminatedPaths());
    }

    public function testHandleMergesCookiesSentInSeveralHeaders(): void
    {
        $response = self::handleHttpEvent('/cookies', [
            'multiValueHeaders' => [
                'cookie' => ['first=1', 'second=2'],
            ],
        ]);

        self::assertSame(200, $response['statusCode']);
        self::assertJsonStringEqualsJsonString('{"first":"1","second":"2"}', $response['body']);
    }

    public function testHandleReturnsHealthChecks(): void
    {
        $response = self::handleHttpEvent('/easy-serverless/health-check');

        self::assertSame(200, $response['statusCode']);
        self::assertJsonStringEqualsJsonString(
            '{"checks":{"sanity":{"isHealthy":true,"reason":null},"some-checker":{"isHealthy":true,"reason":null}}}',
            $response['body']
        );
    }

    public function testHandleReturnsReasonOfFailedHealthCheck(): void
    {
        self::getService(SomeHealthChecker::class)->invalidate('Some reason');

        $response = self::handleHttpEvent('/easy-serverless/health-check');

        self::assertSame(500, $response['statusCode']);
        self::assertJsonStringEqualsJsonString(
            '{"checks":{"sanity":{"isHealthy":true,"reason":null},'
            . '"some-checker":{"isHealthy":false,"reason":"Some reason"}}}',
            $response['body']
        );
        self::assertTrue(self::getService(TestHandler::class)->hasDebug([
            'context' => [
                'reason' => 'Some reason',
            ],
            'message' => 'Health check "some-checker" result: unhealthy',
        ]));
    }

    public function testHandleSetsRequestContext(): void
    {
        self::handleHttpEvent('/cookies', [
            'requestContext' => [
                'stage' => 'some-stage',
            ],
        ]);

        self::assertSame(['stage' => 'some-stage'], LambdaContextHelper::getRequestContext());
        self::assertSame('{"stage":"some-stage"}', $_ENV['LAMBDA_REQUEST_CONTEXT']);
        self::assertSame('{"stage":"some-stage"}', \getenv('LAMBDA_REQUEST_CONTEXT'));
    }

    public function testHandleUsesCustomEventTransformer(): void
    {
        $sut = new SymfonyHttpHandler(
            self::bootKernel(),
            httpEventTransformer: new PathEventTransformer('/cookies')
        );

        $response = $sut->handle([
            'httpMethod' => 'GET',
            'path' => '/not-found',
            'requestContext' => [],
        ], Context::fake());

        self::assertSame(200, $response['statusCode']);
    }

    public function testHandleUsesCustomHttpMessageFactory(): void
    {
        $sut = new SymfonyHttpHandler(self::bootKernel(), psrHttpFactory: new HeaderHttpMessageFactory());

        $response = $sut->handle([
            'httpMethod' => 'GET',
            'multiValueHeaders' => [],
            'path' => '/cookies',
            'requestContext' => [],
        ], Context::fake());

        self::assertSame(['some-value'], $response['multiValueHeaders']['X-Some-Header']);
    }

    public function testHandleUsesPaginationOfEachRequest(): void
    {
        $firstResponse = self::handleHttpEvent('/pagination', [
            'multiValueQueryStringParameters' => [
                'page' => ['2'],
            ],
        ]);
        $secondResponse = self::handleHttpEvent('/pagination', [
            'multiValueQueryStringParameters' => [
                'page' => ['3'],
            ],
        ]);

        self::assertSame('{"page":2}', $firstResponse['body']);
        self::assertSame('{"page":3}', $secondResponse['body']);
    }
}
