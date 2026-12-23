<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application\EasyWebhook\Middleware;

use EonX\EasyRequestId\Common\Provider\RequestIdProviderInterface;
use EonX\EasyRequestId\EasyWebhook\Middleware\RequestIdWebhookMiddleware;
use EonX\EasyRequestId\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyWebhook\Common\Client\WebhookClientInterface;
use EonX\EasyWebhook\Common\Entity\Webhook;

final class RequestIdWebhookMiddlewareTest extends AbstractApplicationTestCase
{
    public function testGetPrioritySucceeds(): void
    {
        $sut = new RequestIdWebhookMiddleware(self::getContainer()->get(RequestIdProviderInterface::class), 10);

        $result = $sut->getPriority();

        self::assertSame(10, $result);
    }

    public function testProcessSucceeds(): void
    {
        self::bootKernel();
        self::handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);
        self::arrangeHttpResponse('https://example.com/webhook');

        $result = self::getContainer()->get(WebhookClientInterface::class)
            ->sendWebhook(Webhook::create('https://example.com/webhook')->sendNow());

        $headers = $result->getWebhook()
            ->getHttpClientOptions()['headers'] ?? [];
        self::assertTrue($result->isSuccessful());
        self::assertSame('correlation-id', $headers['X-CORRELATION-ID'] ?? null);
        self::assertSame('request-id', $headers['X-REQUEST-ID'] ?? null);
    }

    public function testProcessSucceedsAndKeepsOtherHeaders(): void
    {
        self::bootKernel();
        self::handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);
        self::arrangeHttpResponse('https://example.com/webhook');
        $webhook = Webhook::create('https://example.com/webhook')
            ->header('X-Custom', 'custom')
            ->sendNow();

        $result = self::getContainer()->get(WebhookClientInterface::class)
            ->sendWebhook($webhook);

        self::assertSame(
            [
                'X-Custom' => 'custom',
                'X-CORRELATION-ID' => 'correlation-id',
                'X-REQUEST-ID' => 'request-id',
            ],
            $result->getWebhook()
                ->getHttpClientOptions()['headers'] ?? null
        );
    }
}
