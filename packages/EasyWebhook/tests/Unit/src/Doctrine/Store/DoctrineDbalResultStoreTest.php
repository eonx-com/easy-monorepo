<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Doctrine\Store;

use Carbon\CarbonImmutable;
use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Entity\WebhookInterface;
use EonX\EasyWebhook\Common\Entity\WebhookResult;
use EonX\EasyWebhook\Doctrine\Store\DoctrineDbalResultStore;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class DoctrineDbalResultStoreTest extends AbstractDoctrineDbalStoreTestCase
{
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function testStore(): void
    {
        $store = $this->getStore();
        $webhook = Webhook::create('https://eonx.com', null, WebhookInterface::DEFAULT_METHOD)
            ->id('webhook-id');
        $result = new WebhookResult($webhook);

        $store->store($result);

        self::assertNotEmpty($result->getId());
    }

    public function testStoreInsertsResultWithGivenId(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-01-01 12:00:00', 'UTC'));
        $httpClient = new MockHttpClient(new MockResponse('some-content', [
            'http_code' => 201,
            'response_headers' => [
                'X-Some-Header' => 'some-value',
            ],
        ]));
        $result = new WebhookResult(
            self::createWebhook(),
            $httpClient->request('POST', 'https://some-url.example/webhooks')
        )->setId('some-result');

        $this->getStore()
            ->store($result);

        $row = $this->fetchStoredRow();
        /** @var array{content: string, headers: array<string, string[]>, status_code: int} $response */
        $response = \json_decode((string) $row['response'], true);
        self::assertSame('some-content', $response['content']);
        self::assertSame(['some-value'], $response['headers']['x-some-header']);
        self::assertSame(201, $response['status_code']);
        self::assertSame('{"headers":{"X-Some-Header":"some-value"}}', $row['http_options']);
        self::assertSame('PUT', $row['method']);
        self::assertNull($row['throwable']);
        self::assertSame('https://some-url.example/webhooks', $row['url']);
        self::assertSame(Webhook::class, $row['webhook_class']);
        self::assertSame('some-webhook', $row['webhook_id']);
        self::assertSame('2026-01-01 12:00:00', $row['created_at']);
        self::assertSame('2026-01-01 12:00:00', $row['updated_at']);
    }

    public function testStoreUpdatesExistingResult(): void
    {
        $store = $this->getStore();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-01-01 12:00:00', 'UTC'));
        $store->store(new WebhookResult(self::createWebhook())->setId('some-result'));
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-01-01 12:00:05', 'UTC'));
        $result = new WebhookResult(self::createWebhook(), null, new RuntimeException('some-message'))
            ->setId('some-result');

        $store->store($result);

        $row = $this->fetchStoredRow();
        self::assertStringContainsString('some-message', (string) $row['throwable']);
        self::assertSame('2026-01-01 12:00:00', $row['created_at']);
        self::assertSame('2026-01-01 12:00:05', $row['updated_at']);
    }

    private static function createWebhook(): WebhookInterface
    {
        return Webhook::create('https://some-url.example/webhooks', null, 'PUT')
            ->id('some-webhook')
            ->header('X-Some-Header', 'some-value');
    }

    private function fetchStoredRow(): array
    {
        $rows = $this->getDoctrineDbalConnection()
            ->fetchAllAssociative('SELECT * FROM easy_webhook_results');

        self::assertCount(1, $rows);
        self::assertSame('some-result', $rows[0]['id']);

        return $rows[0];
    }

    private function getStore(): DoctrineDbalResultStore
    {
        return new DoctrineDbalResultStore(
            self::getRandomGenerator(),
            $this->getDoctrineDbalConnection(),
            $this->getDataCleaner()
        );
    }
}
