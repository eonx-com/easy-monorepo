<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application\EasyErrorHandler\Builder;

use EonX\EasyRequestId\Common\Provider\RequestIdProviderInterface;
use EonX\EasyRequestId\EasyErrorHandler\Builder\RequestIdErrorResponseBuilder;
use EonX\EasyRequestId\Tests\Application\AbstractApplicationTestCase;
use Exception;

final class RequestIdErrorResponseBuilderTest extends AbstractApplicationTestCase
{
    public function testBuildHeadersSucceeds(): void
    {
        self::bootKernel();

        $response = self::handleRequest('/failure', [
            'Accept' => 'application/json',
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('correlation-id', $response->headers->get('X-CORRELATION-ID'));
        self::assertSame('request-id', $response->headers->get('X-REQUEST-ID'));
    }

    public function testBuildHeadersSucceedsAndKeepsOtherHeaders(): void
    {
        self::bootKernel();
        self::handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);
        $sut = new RequestIdErrorResponseBuilder(self::getContainer()->get(RequestIdProviderInterface::class));

        $result = $sut->buildHeaders(new Exception(), [
            'X-Custom' => 'custom',
        ]);

        self::assertSame(
            [
                'X-Custom' => 'custom',
                'X-CORRELATION-ID' => 'correlation-id',
                'X-REQUEST-ID' => 'request-id',
            ],
            $result
        );
    }

    public function testGetPrioritySucceeds(): void
    {
        $sut = new RequestIdErrorResponseBuilder(self::getContainer()->get(RequestIdProviderInterface::class), 10);

        $result = $sut->getPriority();

        self::assertSame(10, $result);
    }
}
