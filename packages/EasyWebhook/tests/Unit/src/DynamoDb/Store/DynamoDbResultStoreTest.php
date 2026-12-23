<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\DynamoDb\Store;

use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Entity\WebhookResult;
use EonX\EasyWebhook\DynamoDb\Store\DynamoDbResultStore;
use Symfony\Component\HttpClient\Response\MockResponse;

final class DynamoDbResultStoreTest extends AbstractDynamoDbStoreTestCase
{
    public function testStoreCreatesResult(): void
    {
        $sut = new DynamoDbResultStore(
            self::getRandomGenerator(),
            $this->getDataCleaner(),
            $this->createDynamoDbClient()
        );
        $result = self::createResult();

        $sut->store($result);

        self::assertNotNull($result->getId());
        self::assertCount(1, $this->requests);
        self::assertStringEndsWith('.PutItem', $this->requests[0]['operation']);
        self::assertSame('easy_webhook_results', $this->requests[0]['input']['TableName']);
        self::assertSame('attribute_not_exists(id)', $this->requests[0]['input']['ConditionExpression']);
        $item = $this->requests[0]['input']['Item'];
        self::assertSame('2026-01-01 12:00:00', $item['created_at']['S']);
        self::assertSame('{"headers":{"X-Some-Header":"some-value"}}', $item['http_options']['S']);
        self::assertSame('POST', $item['method']['S']);
        self::assertSame('2026-01-01 12:00:00', $item['updated_at']['S']);
        self::assertSame('https://some-url.example/webhooks', $item['url']['S']);
        self::assertSame(Webhook::class, $item['webhook_class']['S']);
        self::assertSame('some-webhook', $item['webhook_id']['S']);
    }

    public function testStoreUpdatesExistingResult(): void
    {
        $sut = new DynamoDbResultStore(
            self::getRandomGenerator(),
            $this->getDataCleaner(),
            $this->createDynamoDbClient(
                self::createConditionalCheckFailedResponse(),
                new MockResponse('{"Item":{"created_at":{"S":"2025-12-31 10:00:00"}}}')
            )
        );

        $sut->store(self::createResult()->setId('some-result'));

        self::assertCount(3, $this->requests);
        self::assertStringEndsWith('.GetItem', $this->requests[1]['operation']);
        self::assertSame([
            'id' => [
                'S' => 'some-result',
            ],
        ], $this->requests[1]['input']['Key']);
        self::assertTrue($this->requests[1]['input']['ConsistentRead']);
        self::assertStringEndsWith('.PutItem', $this->requests[2]['operation']);
        self::assertArrayNotHasKey('ConditionExpression', $this->requests[2]['input']);
        self::assertSame('2025-12-31 10:00:00', $this->requests[2]['input']['Item']['created_at']['S']);
        self::assertSame('2026-01-01 12:00:00', $this->requests[2]['input']['Item']['updated_at']['S']);
    }

    private static function createResult(): WebhookResult
    {
        return new WebhookResult(
            Webhook::create('https://some-url.example/webhooks')
                ->id('some-webhook')
                ->header('X-Some-Header', 'some-value')
        );
    }
}
