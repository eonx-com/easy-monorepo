<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application\Bundle;

use EonX\EasyRequestId\Common\Provider\RequestIdProviderInterface;
use EonX\EasyRequestId\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyWebhook\Common\Client\WebhookClientInterface;
use EonX\EasyWebhook\Common\Entity\Webhook;
use Psr\Log\LoggerInterface;
use Symfony\Component\Config\Definition\Exception\InvalidTypeException;

final class EasyRequestIdBundleTest extends AbstractApplicationTestCase
{
    public function testItDoesNotAddIdsWhenIntegrationsAreDisabled(): void
    {
        self::bootKernel([
            'environment' => 'test_integrations_disabled',
        ]);
        $response = self::handleRequest('/failure', [
            'Accept' => 'application/json',
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);

        self::getContainer()->get(LoggerInterface::class)
            ->info('Some log.');
        $sentHeaders = self::sendHttpRequest();
        self::arrangeHttpResponse('https://example.com/webhook');
        $webhookResult = self::getContainer()->get(WebhookClientInterface::class)
            ->sendWebhook(Webhook::create('https://example.com/webhook')->sendNow());

        self::assertSame('request-id', self::getContainer()->get(RequestIdProviderInterface::class)->getRequestId());
        self::assertFalse($response->headers->has('X-CORRELATION-ID'));
        self::assertFalse($response->headers->has('X-REQUEST-ID'));
        self::assertArrayNotHasKey('X-REQUEST-ID', self::getLogRecord('Some log.')->extra);
        self::assertSame([], $sentHeaders);
        self::assertArrayNotHasKey(
            'X-REQUEST-ID',
            $webhookResult->getWebhook()
                ->getHttpClientOptions()['headers'] ?? []
        );
    }

    public function testItFailsWhenHttpHeaderIsNotString(): void
    {
        $this->expectException(InvalidTypeException::class);
        $this->expectExceptionMessage('Invalid type for path "easy_request_id.http_headers.request_id".');

        self::bootKernel([
            'environment' => 'test_invalid_http_header',
        ]);
    }

    public function testItUsesCustomHttpHeaders(): void
    {
        self::bootKernel([
            'environment' => 'test_custom_http_headers',
        ]);
        $expectedHeaders = [
            'X-Custom-Correlation-Id' => 'correlation-id',
            'X-Custom-Request-Id' => 'request-id',
        ];

        $errorResponse = self::handleRequest('/failure', [
            'Accept' => 'application/json',
            ...$expectedHeaders,
        ]);
        $response = self::handleRequest('/request-id', $expectedHeaders);
        self::getContainer()->get(LoggerInterface::class)
            ->info('Some log.');
        $sentHeaders = self::sendHttpRequest();
        self::arrangeHttpResponse('https://example.com/webhook');
        $webhookResult = self::getContainer()->get(WebhookClientInterface::class)
            ->sendWebhook(Webhook::create('https://example.com/webhook')->sendNow());

        self::assertSame('correlation-id', $errorResponse->headers->get('X-Custom-Correlation-Id'));
        self::assertSame('request-id', $errorResponse->headers->get('X-Custom-Request-Id'));
        self::assertSame(
            'X-Custom-Correlation-Id=correlation-id;X-Custom-Request-Id=request-id',
            $response->getContent()
        );
        self::assertSame($expectedHeaders, self::getLogRecord('Some log.')->extra);
        self::assertSame($expectedHeaders, $sentHeaders);
        self::assertSame(
            $expectedHeaders,
            $webhookResult->getWebhook()
                ->getHttpClientOptions()['headers'] ?? null
        );
    }
}
