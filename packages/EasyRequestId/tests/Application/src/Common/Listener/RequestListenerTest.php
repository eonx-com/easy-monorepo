<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application\Common\Listener;

use EonX\EasyRequestId\Common\Provider\RequestIdProviderInterface;
use EonX\EasyRequestId\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyRequestId\Tests\Fixture\App\Listener\EarlyRequestListener;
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

    public function testInvokeSucceedsBeforeOtherListeners(): void
    {
        self::bootKernel();

        self::handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);

        $extra = self::getLogRecord(EarlyRequestListener::LOG_MESSAGE)->extra;
        self::assertSame('correlation-id', $extra['X-CORRELATION-ID'] ?? null);
        self::assertSame('request-id', $extra['X-REQUEST-ID'] ?? null);
    }

    #[DataProvider('provideHeadersWithoutIds')]
    public function testInvokeSucceedsWithFallbackIds(array $headers): void
    {
        self::bootKernel();

        $response = self::handleRequest('/request-id', $headers);

        $requestIdProvider = self::getContainer()->get(RequestIdProviderInterface::class);
        self::assertTrue(Uuid::isValid($requestIdProvider->getCorrelationId()));
        self::assertTrue(Uuid::isValid($requestIdProvider->getRequestId()));
        self::assertNotSame($requestIdProvider->getCorrelationId(), $requestIdProvider->getRequestId());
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
