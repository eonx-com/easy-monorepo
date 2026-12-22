<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application\EasyWebhook\Middleware;

use EonX\EasyRequestId\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyWebhook\Common\Client\WebhookClientInterface;
use EonX\EasyWebhook\Common\Entity\Webhook;

final class RequestIdWebhookMiddlewareTest extends AbstractApplicationTestCase
{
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
}
