<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application\Aws\HttpHandler;

use Bref\Context\Context;
use EonX\EasyServerless\Aws\Helper\LambdaContextHelper;
use EonX\EasyServerless\Aws\HttpHandler\SymfonyHttpHandler;
use EonX\EasyServerless\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyServerless\Tests\Fixture\App\Listener\TerminateListener;

final class SymfonyHttpHandlerTest extends AbstractApplicationTestCase
{
    public function testAfterInvokeDoesNotTerminateKernelWithoutHttpRequest(): void
    {
        $sut = self::getService(SymfonyHttpHandler::class);
        $sut->handle(['warmer' => true], Context::fake());

        $sut->afterInvoke();

        self::assertSame([], self::getService(TerminateListener::class)->getTerminatedPaths());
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
            '{"checks":{"sanity":{"isHealthy":true,"reason":null}}}',
            $response['body']
        );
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
