<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application\EasyErrorHandler\Builder;

use EonX\EasyRequestId\Tests\Application\AbstractApplicationTestCase;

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
}
