<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\DynamoDb\Store;

use Carbon\CarbonImmutable;
use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Enum\WebhookStatus;
use EonX\EasyWebhook\DynamoDb\Store\DynamoDbStore;
use EonX\EasyWebhook\Tests\Fixture\App\Entity\CustomWebhook;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpClient\Response\MockResponse;

final class DynamoDbStoreTest extends AbstractDynamoDbStoreTestCase
{
    /**
     * @see testStoreSetsTtlAttribute
     */
    public static function provideTtlData(): iterable
    {
        yield 'Default attribute' => [
            'ttlAttribute' => null,
            'expectedAttribute' => 'ttl',
        ];

        yield 'Custom attribute' => [
            'ttlAttribute' => 'some-attribute',
            'expectedAttribute' => 'some-attribute',
        ];
    }

    public function testFindReadsWebhookOfStoredClassFromCustomTable(): void
    {
        $sut = new DynamoDbStore(
            self::getRandomGenerator(),
            $this->getDataCleaner(),
            $this->createDynamoDbClient(new MockResponse((string) \json_encode([
                'Item' => [
                    'class' => [
                        'S' => CustomWebhook::class,
                    ],
                ],
            ]))),
            'some-table'
        );

        $result = $sut->find('some-webhook');

        self::assertInstanceOf(CustomWebhook::class, $result);
        self::assertSame('some-table', $this->requests[0]['input']['TableName']);
    }

    public function testFindReturnsNullWhenWebhookDoesNotExist(): void
    {
        $sut = $this->createStore(new MockResponse('{}'));

        $result = $sut->find('some-webhook');

        self::assertNull($result);
    }

    public function testFindReturnsStoredWebhook(): void
    {
        $this->createStore()
            ->store(
                Webhook::create('https://some-url.example/webhooks', null, 'PUT')
                    ->currentAttempt(1)
                    ->event('some-event')
                    ->extra([
                        'some-extra-key' => 'some-extra-value',
                    ])
                    ->header('X-Some-Header', 'some-value')
                    ->id('some-webhook')
                    ->maxAttempt(3)
                    ->sendAfter(CarbonImmutable::parse('2026-01-02 12:00:00', 'UTC'))
                    ->status(WebhookStatus::FailedPendingRetry)
            );
        $sut = $this->createStore(new MockResponse((string) \json_encode([
            'Item' => $this->requests[0]['input']['Item'],
        ])));

        $result = $sut->find('some-webhook');

        self::assertInstanceOf(Webhook::class, $result);
        self::assertSame(1, $result->getCurrentAttempt());
        self::assertSame('some-event', $result->getEvent());
        self::assertSame([
            'some-extra-key' => 'some-extra-value',
        ], $result->getExtra());
        self::assertSame([
            'headers' => [
                'X-Some-Header' => 'some-value',
            ],
        ], $result->getHttpClientOptions());
        self::assertSame('some-webhook', $result->getId());
        self::assertSame(3, $result->getMaxAttempt());
        self::assertSame('PUT', $result->getMethod());
        self::assertSame('2026-01-02 12:00:00', $result->getSendAfter()?->format('Y-m-d H:i:s'));
        self::assertSame(WebhookStatus::FailedPendingRetry, $result->getStatus());
        self::assertSame('https://some-url.example/webhooks', $result->getUrl());
        self::assertTrue($result->isConfigured());
    }

    public function testStoreCreatesWebhookInCustomTable(): void
    {
        $sut = new DynamoDbStore(
            self::getRandomGenerator(),
            $this->getDataCleaner(),
            $this->createDynamoDbClient(),
            'some-table'
        );
        $webhook = Webhook::create('https://some-url.example/webhooks');

        $sut->store($webhook);

        self::assertNotNull($webhook->getId());
        self::assertCount(1, $this->requests);
        self::assertSame('some-table', $this->requests[0]['input']['TableName']);
        self::assertSame('attribute_not_exists(id)', $this->requests[0]['input']['ConditionExpression']);
        self::assertSame($webhook->getId(), $this->requests[0]['input']['Item']['id']['S']);
        self::assertArrayNotHasKey('ttl', $this->requests[0]['input']['Item']);
    }

    #[DataProvider('provideTtlData')]
    public function testStoreSetsTtlAttribute(?string $ttlAttribute, string $expectedAttribute): void
    {
        $sut = new DynamoDbStore(
            self::getRandomGenerator(),
            $this->getDataCleaner(),
            $this->createDynamoDbClient(),
            null,
            '1 day',
            $ttlAttribute
        );

        $sut->store(Webhook::create('https://some-url.example/webhooks'));

        self::assertSame(
            [
                'N' => '1767355200',
            ],
            $this->requests[0]['input']['Item'][$expectedAttribute]
        );
    }

    public function testStoreUpdatesExistingWebhook(): void
    {
        $sut = $this->createStore(
            self::createConditionalCheckFailedResponse(),
            new MockResponse('{"Item":{"created_at":{"S":"2025-12-31 10:00:00"}}}')
        );

        $sut->store(Webhook::create('https://some-url.example/webhooks')->id('some-webhook'));

        self::assertCount(3, $this->requests);
        self::assertSame([
            'id' => [
                'S' => 'some-webhook',
            ],
        ], $this->requests[1]['input']['Key']);
        self::assertSame('easy_webhooks', $this->requests[1]['input']['TableName']);
        self::assertTrue($this->requests[1]['input']['ConsistentRead']);
        self::assertArrayNotHasKey('ConditionExpression', $this->requests[2]['input']);
        self::assertSame('2025-12-31 10:00:00', $this->requests[2]['input']['Item']['created_at']['S']);
        self::assertSame('2026-01-01 12:00:00', $this->requests[2]['input']['Item']['updated_at']['S']);
    }

    private function createStore(MockResponse ...$responses): DynamoDbStore
    {
        return new DynamoDbStore(
            self::getRandomGenerator(),
            $this->getDataCleaner(),
            $this->createDynamoDbClient(...$responses)
        );
    }
}
