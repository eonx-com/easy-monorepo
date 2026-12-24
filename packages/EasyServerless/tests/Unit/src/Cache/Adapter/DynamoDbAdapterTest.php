<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\src\Cache\Adapter;

use AsyncAws\Core\Credentials\NullProvider;
use AsyncAws\DynamoDb\DynamoDbClient;
use Closure;
use EonX\EasyServerless\Cache\Adapter\DynamoDbAdapter;
use EonX\EasyServerless\Tests\Unit\AbstractUnitTestCase;
use Psr\Cache\CacheItemInterface;
use Symfony\Component\Cache\Marshaller\DefaultMarshaller;
use Symfony\Component\Cache\Marshaller\DeflateMarshaller;
use Symfony\Component\Cache\Marshaller\MarshallerInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class DynamoDbAdapterTest extends AbstractUnitTestCase
{
    private const string TABLE_NAME = 'cache_items';

    private int $batchDeleteCount = 0;

    /**
     * @var list<array{RequestItems: array<string, list<array{PutRequest: array{Item: array<string, array<string, string>>}}>>}>
     */
    private array $batchWriteRequests = [];

    /**
     * @var bool[]
     */
    private array $consistentReads = [];

    /**
     * @var array<string, array<string, array<string, string>>>
     */
    private array $items = [];

    private ?int $scanPageSize = null;

    /**
     * @var array[]
     */
    private array $scanRequests = [];

    private int $unprocessedBatchWrites = 0;

    public function testClearRemovesItemsOfAllPages(): void
    {
        $sut = $this->createAdapter();
        $this->saveItems($sut, 'first', 'second', 'third');
        $this->scanPageSize = 1;

        $result = $sut->clear();

        self::assertTrue($result);
        self::assertSame([], $this->items);
    }

    public function testClearRemovesOnlyItemsOfNamespace(): void
    {
        $this->saveItems($this->createAdapter('another'), 'key');
        $sut = $this->createAdapter('some');
        $this->saveItems($sut, 'key');

        $result = $sut->clear();

        self::assertTrue($result);
        self::assertSame(['another:key'], \array_keys($this->items));
        self::assertCount(1, $this->scanRequests);
        self::assertEquals([
            'ConsistentRead' => true,
            'ExpressionAttributeNames' => [
                '#idAttr' => 'key_id',
            ],
            'ExpressionAttributeValues' => [
                ':namespace' => [
                    'S' => 'some:',
                ],
            ],
            'FilterExpression' => 'begins_with(#idAttr, :namespace)',
            'TableName' => self::TABLE_NAME,
        ], $this->scanRequests[0]);
    }

    public function testClearSucceedsWithoutItems(): void
    {
        $result = $this->createAdapter()
            ->clear();

        self::assertTrue($result);
        self::assertSame(0, $this->batchDeleteCount);
    }

    public function testDeleteItemsRetriesUnprocessedItems(): void
    {
        $sut = $this->createAdapter();
        $this->saveItems($sut, 'first', 'second', 'third');
        $this->unprocessedBatchWrites = 1;

        $result = $sut->deleteItems(['first', 'second']);

        self::assertTrue($result);
        self::assertSame(2, $this->batchDeleteCount);
        self::assertSame(['third'], \array_keys($this->items));
    }

    public function testGetItemSkipsExpiredItem(): void
    {
        $sut = $this->createAdapter();
        $sut->save($sut->getItem('key')->set('value')->expiresAfter(60));
        $this->items['key']['key_expiration'] = ['N' => (string) (\microtime(true) - 1)];

        $item = $sut->getItem('key');

        self::assertFalse($item->isHit());
        self::assertFalse($sut->hasItem('key'));
    }

    public function testGetItemSucceedsWhenEncodedValueHasSpecialCharacters(): void
    {
        $sut = $this->createAdapter();
        $sut->save($sut->getItem('key')->set('>>>???'));

        $item = $sut->getItem('key');

        self::assertTrue($item->isHit());
        self::assertSame('>>>???', $item->get());
    }

    public function testGetItemSucceedsWhenItemHasNoExpiration(): void
    {
        $sut = $this->createAdapter();
        $sut->save($sut->getItem('key')->set('value')->expiresAfter(60));
        unset($this->items['key']['key_expiration']);

        $item = $sut->getItem('key');

        self::assertTrue($item->isHit());
        self::assertSame('value', $item->get());
        self::assertTrue($sut->hasItem('key'));
    }

    public function testGetItemSucceedsWithCustomMarshaller(): void
    {
        $sut = $this->createAdapter(marshaller: new DeflateMarshaller(new DefaultMarshaller()));
        $sut->save($sut->getItem('key')->set('value'));

        $item = $sut->getItem('key');

        self::assertSame('value', $item->get());
        self::assertSame(
            \serialize('value'),
            \gzinflate((string) \base64_decode(\strtr($this->items['key']['key_data']['S'], '._', '/+'), true))
        );
    }

    public function testGetItemsReturnsItemsAfterExpiredItem(): void
    {
        $sut = $this->createAdapter();
        $sut->saveDeferred($sut->getItem('first')->set('first-value')->expiresAfter(60));
        $sut->saveDeferred($sut->getItem('second')->set('second-value')->expiresAfter(60));
        $sut->saveDeferred($sut->getItem('third')->set('third-value')->expiresAfter(60));
        $sut->commit();
        $this->items['first']['key_expiration'] = ['N' => (string) (\microtime(true) - 1)];

        $items = \iterator_to_array($sut->getItems(['first', 'second', 'third']));

        self::assertEquals(
            ['first' => null, 'second' => 'second-value', 'third' => 'third-value'],
            \array_map(static fn(CacheItemInterface $item): mixed => $item->get(), $items)
        );
    }

    public function testGetItemsReturnsNothingWithoutKeys(): void
    {
        $result = $this->createAdapter()
            ->getItems();

        self::assertSame([], \iterator_to_array($result));
    }

    public function testHasItemReturnsFalseForMissingItem(): void
    {
        self::assertFalse($this->createAdapter()->hasItem('key'));
    }

    public function testItemsUseConfiguredAttributesAndTable(): void
    {
        $writeRequests = [];
        $dynamoDbClient = self::createDynamoDbClient(
            static function (string $method, string $url, array $options) use (&$writeRequests): MockResponse {
                /** @var array{RequestItems: array<string, list<array{PutRequest: array{Item: array<string, array>}}>>} $request */
                $request = \json_decode((string) $options['body'], true, flags: \JSON_THROW_ON_ERROR);
                $writeRequests = $request['RequestItems'];

                return new MockResponse('{}');
            }
        );
        $sut = new DynamoDbAdapter(
            defaultLifetime: 60,
            dynamoDbClient: $dynamoDbClient,
            options: [
                'data_attr' => 'some_data',
                'expiration_attr' => 'some_expiration',
                'id_attr' => 'some_id',
                'table_name' => 'some_table',
            ]
        );

        $sut->save($sut->getItem('key')->set('>>>???'));

        self::assertSame(['some_table'], \array_keys($writeRequests));
        $item = $writeRequests['some_table'][0]['PutRequest']['Item'];
        self::assertCount(3, $item);
        self::assertSame(['S' => 'czo2OiI_Pj4.Pz8iOw=='], $item['some_data']);
        self::assertSame(['N'], \array_keys($item['some_expiration']));
        self::assertSame(['S' => 'key'], $item['some_id']);
    }

    public function testReadsAreConsistent(): void
    {
        $sut = $this->createAdapter();

        $sut->getItem('key')
            ->isHit();
        $sut->hasItem('key');

        self::assertSame([true, true], $this->consistentReads);
    }

    public function testSaveFailsWhenValueCannotBeSerialized(): void
    {
        $sut = $this->createAdapter();

        $result = $sut->save($sut->getItem('key')->set(static fn(): null => null));

        self::assertFalse($result);
        self::assertSame([], $this->batchWriteRequests);
    }

    public function testSaveSucceedsWhenDynamoDbReturnsUnprocessedItems(): void
    {
        $sut = $this->createAdapter();
        $this->unprocessedBatchWrites = 1;

        $result = $sut->save($sut->getItem('key')->set('value')->expiresAfter(60));

        self::assertTrue($result);
        self::assertCount(2, $this->batchWriteRequests);
        self::assertSame($this->batchWriteRequests[0], $this->batchWriteRequests[1]);
        self::assertSame([self::TABLE_NAME], \array_keys($this->batchWriteRequests[1]['RequestItems']));
        self::assertSame(
            'key',
            $this->batchWriteRequests[1]['RequestItems'][self::TABLE_NAME][0]['PutRequest']['Item']['key_id']['S']
        );
        self::assertSame(
            $this->batchWriteRequests[0]['RequestItems'][self::TABLE_NAME][0]['PutRequest']['Item'],
            $this->items['key']
        );
    }

    public function testSaveSucceedsWithPositiveLifetime(): void
    {
        $sut = $this->createAdapter();
        $before = \microtime(true);

        $result = $sut->save($sut->getItem('key')->set('value')->expiresAfter(60));

        self::assertTrue($result);
        self::assertArrayHasKey('key_expiration', $this->items['key']);
        self::assertEqualsWithDelta($before + 60, (float) $this->items['key']['key_expiration']['N'], 2.0);
        self::assertSame('value', $sut->getItem('key')->get());
        self::assertTrue($sut->hasItem('key'));
    }

    public function testSaveSucceedsWithZeroLifetime(): void
    {
        $sut = $this->createAdapter();

        $result = $sut->save($sut->getItem('key')->set('value'));

        self::assertTrue($result);
        self::assertArrayHasKey('key', $this->items);
        self::assertArrayNotHasKey('key_expiration', $this->items['key']);
        $item = $sut->getItem('key');
        self::assertTrue($item->isHit());
        self::assertSame('value', $item->get());
        self::assertTrue($sut->hasItem('key'));
    }

    private static function createDynamoDbClient(Closure $responseFactory): DynamoDbClient
    {
        return new DynamoDbClient(
            [
                'endpoint' => 'http://dynamodb.test',
                'region' => 'ap-southeast-2',
            ],
            new NullProvider(),
            new MockHttpClient($responseFactory)
        );
    }

    /**
     * @return array{UnprocessedItems?: array<string, list<array{DeleteRequest: array{Key: array{key_id: array{S: string}}}}>>}
     */
    private function batchDeleteItem(string $body): array
    {
        /** @var array{RequestItems: array<string, list<array{DeleteRequest: array{Key: array{key_id: array{S: string}}}}>>} $request */
        $request = \json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        $this->batchDeleteCount++;

        if ($this->unprocessedBatchWrites > 0) {
            $this->unprocessedBatchWrites--;

            return [
                'UnprocessedItems' => $request['RequestItems'],
            ];
        }

        foreach ($request['RequestItems'][self::TABLE_NAME] as $writeRequest) {
            unset($this->items[$writeRequest['DeleteRequest']['Key']['key_id']['S']]);
        }

        return [];
    }

    /**
     * @return array{Responses: array<string, list<array<string, array<string, string>>>>}
     */
    private function batchGetItem(string $body): array
    {
        /** @var array{RequestItems: array{cache_items: array{ConsistentRead?: bool, Keys: list<array{key_id: array{S: string}}>}}} $request */
        $request = \json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        $this->consistentReads[] = $request['RequestItems'][self::TABLE_NAME]['ConsistentRead'] ?? false;
        $items = [];

        foreach ($request['RequestItems'][self::TABLE_NAME]['Keys'] as $key) {
            $id = $key['key_id']['S'];

            if (isset($this->items[$id])) {
                $items[] = $this->items[$id];
            }
        }

        $anotherItems = \array_map(
            static fn(array $item): array => [
                ...$item,
                'key_data' => [
                    'S' => \base64_encode(\serialize('another-value')),
                ],
            ],
            $items
        );

        return [
            'Responses' => [
                'another_table' => $anotherItems,
                self::TABLE_NAME => $items,
                'last_table' => $anotherItems,
            ],
        ];
    }

    /**
     * @return array{UnprocessedItems?: array<string, list<array{PutRequest: array{Item: array<string, array<string, string>>}}>>}
     */
    private function batchWriteItem(string $body): array
    {
        /** @var array{RequestItems: array<string, list<array{PutRequest: array{Item: array{key_id: array{S: string}}&array<string, array<string, string>>}}>>} $request */
        $request = \json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        $this->batchWriteRequests[] = $request;

        if ($this->unprocessedBatchWrites > 0) {
            $this->unprocessedBatchWrites--;

            return [
                'UnprocessedItems' => $request['RequestItems'],
            ];
        }

        foreach ($request['RequestItems'][self::TABLE_NAME] as $writeRequest) {
            $item = $writeRequest['PutRequest']['Item'];
            $this->items[$item['key_id']['S']] = $item;
        }

        return [];
    }

    private function createAdapter(
        ?string $namespace = null,
        MarshallerInterface $marshaller = new DefaultMarshaller(),
    ): DynamoDbAdapter {
        return new DynamoDbAdapter(
            namespace: $namespace,
            dynamoDbClient: self::createDynamoDbClient($this->handleDynamoDbRequest(...)),
            marshaller: $marshaller
        );
    }

    /**
     * @return array{Item?: array<string, array<string, string>>}
     */
    private function getItem(string $body): array
    {
        /** @var array{ConsistentRead?: bool, Key: array{key_id: array{S: string}}} $request */
        $request = \json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        $this->consistentReads[] = $request['ConsistentRead'] ?? false;
        $id = $request['Key']['key_id']['S'];

        return isset($this->items[$id]) ? ['Item' => $this->items[$id]] : [];
    }

    /**
     * @param array{body: string, normalized_headers: array<string, list<string>>} $options
     */
    private function handleDynamoDbRequest(string $method, string $url, array $options): MockResponse
    {
        self::assertSame('http://dynamodb.test/', $url);
        $target = \substr($options['normalized_headers']['x-amz-target'][0], \strlen('X-Amz-Target: '));

        $response = match ($target) {
            'DynamoDB_20120810.BatchGetItem' => $this->batchGetItem($options['body']),
            'DynamoDB_20120810.BatchWriteItem' => \str_contains($options['body'], '"DeleteRequest"')
                ? $this->batchDeleteItem($options['body'])
                : $this->batchWriteItem($options['body']),
            'DynamoDB_20120810.GetItem' => $this->getItem($options['body']),
            'DynamoDB_20120810.Scan' => $this->scan($options['body']),
            default => self::fail(\sprintf('Unexpected DynamoDB request "%s".', $target)),
        };

        return new MockResponse(\json_encode($response, \JSON_THROW_ON_ERROR));
    }

    private function saveItems(DynamoDbAdapter $adapter, string ...$keys): void
    {
        foreach ($keys as $key) {
            $adapter->save($adapter->getItem($key)->set('value'));
        }
    }

    /**
     * @return array{Items: list<array<string, array<string, string>>>, LastEvaluatedKey?: array{key_id: array{S: string}}}
     */
    private function scan(string $body): array
    {
        /** @var array{ExclusiveStartKey?: array{key_id: array{S: string}}, ExpressionAttributeValues?: array{':namespace': array{S: string}}} $request */
        $request = \json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        $this->scanRequests[] = $request;
        $startId = $request['ExclusiveStartKey']['key_id']['S'] ?? '';
        $namespace = $request['ExpressionAttributeValues'][':namespace']['S'] ?? '';
        $items = \array_filter(
            $this->items,
            static fn(string $id): bool => $id > $startId,
            \ARRAY_FILTER_USE_KEY
        );
        \ksort($items);
        $page = \array_slice($items, 0, $this->scanPageSize);
        $response = [
            'Items' => \array_values(\array_filter(
                $page,
                static fn(string $id): bool => \str_starts_with($id, $namespace),
                \ARRAY_FILTER_USE_KEY
            )),
        ];

        if (\count($page) < \count($items)) {
            $response['LastEvaluatedKey'] = [
                'key_id' => [
                    'S' => (string) \array_key_last($page),
                ],
            ];
        }

        return $response;
    }
}
