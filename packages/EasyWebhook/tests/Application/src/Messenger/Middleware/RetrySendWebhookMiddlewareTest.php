<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Application\Messenger\Middleware;

use Doctrine\DBAL\Connection;
use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Enum\WebhookStatus;
use EonX\EasyWebhook\Common\Store\StoreInterface;
use EonX\EasyWebhook\Messenger\Message\SendWebhookMessage;
use EonX\EasyWebhook\Tests\Application\AbstractApplicationTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

final class RetrySendWebhookMiddlewareTest extends AbstractApplicationTestCase
{
    use ClockSensitiveTrait;

    protected function setUp(): void
    {
        parent::setUp();

        self::mockTime('2026-01-01 12:00:00');
        self::bootKernel([
            'environment' => 'test_doctrine_store',
        ]);
        self::createDoctrineTables();
    }

    public function testFailedWebhookIsNotSentAgainAfterLastAttempt(): void
    {
        self::arrangeHttpResponse(
            method: 'POST',
            url: 'https://some-url.example/webhooks',
            responseCode: 500,
            requestsCount: 2
        );
        $webhook = Webhook::create('https://some-url.example/webhooks')
            ->id('some-webhook')
            ->maxAttempt(2);
        self::getWebhookClient()->sendWebhook($webhook);

        self::consumeAsyncMessages(expectedDelays: [1]);

        self::assertCountOfMessagesSentToAsyncTransport(2, SendWebhookMessage::class);
        self::assertStoredWebhook(WebhookStatus::Failed, 2);
        self::assertSame(2, self::countStoredResults());
    }

    public function testFailedWebhookIsSentAgainUntilItSucceeds(): void
    {
        self::arrangeHttpResponse(
            method: 'POST',
            url: 'https://some-url.example/webhooks',
            json: [
                'some-key' => 'some-value',
            ],
            responseCode: 500
        );
        self::arrangeHttpResponse(
            method: 'POST',
            url: 'https://some-url.example/webhooks',
            json: [
                'some-key' => 'some-value',
            ]
        );
        $webhook = Webhook::create('https://some-url.example/webhooks', [
            'some-key' => 'some-value',
        ])
            ->id('some-webhook')
            ->maxAttempt(3);
        self::getWebhookClient()->sendWebhook($webhook);

        self::consumeAsyncMessages(expectedDelays: [1]);

        self::assertCountOfMessagesSentToAsyncTransport(2, SendWebhookMessage::class);
        self::assertStoredWebhook(WebhookStatus::Success, 2);
        self::assertSame(2, self::countStoredResults());
    }

    private static function assertStoredWebhook(WebhookStatus $expectedStatus, int $expectedCurrentAttempt): void
    {
        $webhook = self::getService(StoreInterface::class)->find('some-webhook');

        self::assertSame($expectedStatus, $webhook?->getStatus());
        self::assertSame($expectedCurrentAttempt, $webhook->getCurrentAttempt());
    }

    private static function countStoredResults(): int
    {
        $resultIds = self::getService(Connection::class)
            ->fetchFirstColumn('SELECT id FROM easy_webhook_results WHERE webhook_id = ?', ['some-webhook']);

        return \count($resultIds);
    }
}
