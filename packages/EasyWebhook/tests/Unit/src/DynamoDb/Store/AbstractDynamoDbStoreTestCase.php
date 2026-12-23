<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\DynamoDb\Store;

use AsyncAws\DynamoDb\DynamoDbClient;
use Carbon\CarbonImmutable;
use EonX\EasyWebhook\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

abstract class AbstractDynamoDbStoreTestCase extends AbstractUnitTestCase
{
    /**
     * @var array<int, array{operation: string, input: array}>
     */
    protected array $requests = [];

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-01-01 12:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    protected static function createConditionalCheckFailedResponse(): MockResponse
    {
        return new MockResponse(
            '{"__type":"com.amazonaws.dynamodb.v20120810#ConditionalCheckFailedException","message":"some-message"}',
            [
                'http_code' => 400,
            ]
        );
    }

    protected function createDynamoDbClient(MockResponse ...$responses): DynamoDbClient
    {
        $httpClient = new MockHttpClient(
            function (string $method, string $url, array $options) use (&$responses): MockResponse {
                /** @var array $input */
                $input = \json_decode((string) $options['body'], true);
                $this->requests[] = [
                    'input' => $input,
                    'operation' => (string) $options['normalized_headers']['x-amz-target'][0],
                ];

                return \array_shift($responses) ?? new MockResponse('{}');
            }
        );

        return new DynamoDbClient([
            'accessKeyId' => 'some-key',
            'accessKeySecret' => 'some-secret',
            'region' => 'ap-southeast-2',
        ], null, $httpClient);
    }
}
