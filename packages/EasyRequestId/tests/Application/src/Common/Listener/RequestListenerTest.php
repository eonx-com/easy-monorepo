<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application\Common\Listener;

use EonX\EasyRequestId\Common\Provider\RequestIdProviderInterface;
use EonX\EasyRequestId\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Uid\Uuid;

final class RequestListenerTest extends AbstractApplicationTestCase
{
    /**
     * @see testInvokeSucceedsWithFallbackIds
     */
    public static function provideHeadersWithoutIds(): iterable
    {
        yield 'no headers' => [[]];

        yield 'empty headers' => [[
            'X-CORRELATION-ID' => '',
            'X-REQUEST-ID' => '',
        ]];
    }

    public function testInvokeSucceeds(): void
    {
        self::bootKernel();

        $response = self::handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);

        self::assertSame(
            'X-CORRELATION-ID=correlation-id;X-REQUEST-ID=request-id',
            $response->getContent()
        );
    }

    public function testInvokeSucceedsAndIgnoresSubRequest(): void
    {
        self::bootKernel();

        $response = self::handleRequest('/sub-request', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);

        self::assertSame(
            'X-CORRELATION-ID=correlation-id;X-REQUEST-ID=request-id',
            $response->getContent()
        );
    }

    #[DataProvider('provideHeadersWithoutIds')]
    public function testInvokeSucceedsWithFallbackIds(array $headers): void
    {
        self::bootKernel();

        $response = self::handleRequest('/request-id', $headers);

        $requestIdProvider = self::getContainer()->get(RequestIdProviderInterface::class);
        self::assertTrue(Uuid::isValid($requestIdProvider->getCorrelationId()));
        self::assertTrue(Uuid::isValid($requestIdProvider->getRequestId()));
        self::assertSame(
            \sprintf(
                'X-CORRELATION-ID=%s;X-REQUEST-ID=%s',
                $requestIdProvider->getCorrelationId(),
                $requestIdProvider->getRequestId()
            ),
            $response->getContent()
        );
    }
}
