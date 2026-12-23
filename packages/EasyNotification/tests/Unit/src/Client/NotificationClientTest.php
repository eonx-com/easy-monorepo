<?php
declare(strict_types=1);

namespace EonX\EasyNotification\Tests\Unit\Client;

use Closure;
use EonX\EasyNotification\Client\NotificationClient;
use EonX\EasyNotification\Client\NotificationClientInterface;
use EonX\EasyNotification\Configurator\IdempotencyKeyQueueMessageConfigurator;
use EonX\EasyNotification\Configurator\ProviderHeaderQueueMessageConfigurator;
use EonX\EasyNotification\Configurator\QueueUrlQueueMessageConfigurator;
use EonX\EasyNotification\Configurator\RealTimeBodyQueueMessageConfigurator;
use EonX\EasyNotification\Configurator\SignatureQueueMessageConfigurator;
use EonX\EasyNotification\Configurator\TypeQueueMessageConfigurator;
use EonX\EasyNotification\Enum\MessageStatus;
use EonX\EasyNotification\Enum\MessageType;
use EonX\EasyNotification\Exception\ApiRequestFailedException;
use EonX\EasyNotification\Exception\ConfigRequiredException;
use EonX\EasyNotification\Message\RealTimeMessage;
use EonX\EasyNotification\Tests\Stub\Factory\SqsQueueTransportFactoryStub;
use EonX\EasyNotification\Tests\Stub\HttpClient\HttpClientStub;
use EonX\EasyNotification\Tests\Stub\SqsClient\SqsClientStub;
use EonX\EasyNotification\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyNotification\ValueObject\Config;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class NotificationClientTest extends AbstractUnitTestCase
{
    use PrivatePropertyAccessTrait;

    /**
     * @see testItThrowsExceptionWhenConfigIsNotSet
     */
    public static function provideCallsThatRequireConfig(): iterable
    {
        yield 'deleteMessage' => [
            'call' => static fn(NotificationClientInterface $client) => $client->deleteMessage('some-message-id'),
            'expectedMethod' => 'deleteMessage',
        ];

        yield 'getMessages' => [
            'call' => static fn(NotificationClientInterface $client): array => $client->getMessages(['some-topic']),
            'expectedMethod' => 'getMessages',
        ];

        yield 'send' => [
            'call' => static fn(NotificationClientInterface $client) => $client->send(RealTimeMessage::create()),
            'expectedMethod' => 'send',
        ];

        yield 'updateMessagesStatus' => [
            'call' => static fn(NotificationClientInterface $client) => $client->updateMessagesStatus(
                ['some-message-id'],
                MessageStatus::Read
            ),
            'expectedMethod' => 'updateMessagesStatus',
        ];
    }

    public function testApiRequestException(): void
    {
        $this->expectException(ApiRequestFailedException::class);

        $config = Config::fromArray(self::$defaultConfig);
        $httpClient = new MockHttpClient([new MockResponse('invalid-content')]);
        $client = $this->getNotificationClient(null, $httpClient)
            ->withConfig($config);

        $client->deleteMessage('message-id');
    }

    public function testApiRequestExceptionKeepsReasonOfFailure(): void
    {
        $httpClient = new MockHttpClient([new MockResponse('', [
            'http_code' => 500,
        ])]);
        $client = $this->getNotificationClient(null, $httpClient)
            ->withConfig(Config::fromArray(self::$defaultConfig));

        try {
            $client->deleteMessage('some-message-id');
            self::fail('Exception was not thrown.');
        } catch (ApiRequestFailedException $exception) {
            self::assertSame(
                'API Request failed: HTTP 500 returned for "http://eonx.com/messages/some-message-id".',
                $exception->getMessage()
            );
            self::assertSame(500, $exception->getCode());
            self::assertInstanceOf(ServerExceptionInterface::class, $exception->getPrevious());
        }
    }

    public function testDeleteMessage(): void
    {
        $config = Config::fromArray(self::$defaultConfig);
        $httpClientStub = new HttpClientStub();
        $client = $this->getNotificationClient(null, $httpClientStub)
            ->withConfig($config);

        $client->deleteMessage('message-id');

        $expectedOptions = [
            'auth_basic' => [$config->getApiKey()],
            'headers' => [
                'Accept' => 'application/json',
            ],
        ];

        self::assertSame('DELETE', $httpClientStub->getMethod());
        self::assertSame($config->getApiUrl() . 'messages/message-id', $httpClientStub->getUrl());
        self::assertEquals($expectedOptions, $httpClientStub->getOptions());
    }

    public function testGetMessages(): void
    {
        $config = Config::fromArray(self::$defaultConfig);
        $httpClientStub = new HttpClientStub();
        $client = $this->getNotificationClient(null, $httpClientStub)
            ->withConfig($config);

        $client->getMessages(['topic', 'another-topic'], [
            'query' => [
                'my-query' => 'my-value',
            ],
        ]);

        $expectedOptions = [
            'auth_basic' => [$config->getApiKey()],
            'headers' => [
                'Accept' => 'application/json',
            ],
            'query' => [
                'topic' => ['topic', 'another-topic'],
                'my-query' => 'my-value',
            ],
        ];

        self::assertSame('GET', $httpClientStub->getMethod());
        self::assertSame($config->getApiUrl() . 'messages', $httpClientStub->getUrl());
        self::assertEquals($expectedOptions, $httpClientStub->getOptions());
    }

    public function testGetMessagesReturnsEmptyArrayWhenResponseHasNoContent(): void
    {
        $httpClient = new MockHttpClient([new MockResponse('', [
            'http_code' => 204,
        ])]);
        $client = $this->getNotificationClient(null, $httpClient)
            ->withConfig(Config::fromArray(self::$defaultConfig));

        $result = $client->getMessages(['some-topic']);

        self::assertSame([], $result);
    }

    #[DataProvider('provideCallsThatRequireConfig')]
    public function testItThrowsExceptionWhenConfigIsNotSet(Closure $call, string $expectedMethod): void
    {
        $client = $this->getNotificationClient();

        $this->expectException(ConfigRequiredException::class);
        $this->expectExceptionMessage(\sprintf(
            'Config must be set before calling "%s::%s"',
            NotificationClient::class,
            $expectedMethod
        ));

        $call($client);
    }

    public function testItThrowsExceptionWhenConfigIsReset(): void
    {
        $client = $this->getNotificationClient()
            ->withConfig(Config::fromArray(self::$defaultConfig));
        $client->withConfig();

        $this->expectException(ConfigRequiredException::class);
        $this->expectExceptionMessage(\sprintf(
            'Config must be set before calling "%s::send"',
            NotificationClient::class
        ));

        $client->send(RealTimeMessage::create());
    }

    public function testSend(): void
    {
        $config = Config::fromArray(self::$defaultConfig);
        $sqsClientStub = new SqsClientStub();
        $client = $this->getNotificationClient($sqsClientStub);

        $client->withConfig($config)
            ->send(RealTimeMessage::create([
                'name' => 'nathan',
            ], ['topic']));

        $expected = [
            'QueueUrl' => self::$defaultConfig['queueUrl'],
            'MessageAttributes' => [
                'provider' => [
                    'DataType' => 'String',
                    'StringValue' => self::$defaultConfig['externalId'],
                ],
                'type' => [
                    'DataType' => 'String',
                    'StringValue' => MessageType::RealTime->value,
                ],
            ],
            'MessageBody' => '{"body":"{\"name\":\"nathan\"}","topics":["topic"]}',
        ];

        self::assertEquals($expected, $sqsClientStub->getCalls()[0]);
    }

    public function testSendApiRequestThrowsExceptionWhenConfigIsNotSet(): void
    {
        $client = $this->getNotificationClient();

        $this->expectException(ConfigRequiredException::class);
        $this->expectExceptionMessage('Config must be set before calling "GET"');

        $this->callPrivateMethod($client, 'sendApiRequest', 'GET', 'messages');
    }

    public function testSendAppliesConfiguratorsWithLowerPriorityFirst(): void
    {
        $sqsClientStub = new SqsClientStub();
        $client = new NotificationClient(
            [
                new SignatureQueueMessageConfigurator(10),
                new QueueUrlQueueMessageConfigurator(),
                new RealTimeBodyQueueMessageConfigurator(-10),
            ],
            new SqsQueueTransportFactoryStub($sqsClientStub)
        );

        $client->withConfig(Config::fromArray(self::$defaultConfig))
            ->send(RealTimeMessage::create());

        self::assertArrayHasKey('signature', $sqsClientStub->getCalls()[0]['MessageAttributes']);
    }

    public function testSendIgnoresObjectsThatAreNotConfigurators(): void
    {
        $sqsClientStub = new SqsClientStub();
        $client = new NotificationClient(
            [new stdClass(), ...$this->getConfigurators()],
            new SqsQueueTransportFactoryStub($sqsClientStub)
        );

        $client->withConfig(Config::fromArray(self::$defaultConfig))
            ->send(RealTimeMessage::create());

        self::assertCount(1, $sqsClientStub->getCalls());
    }

    public function testSendUsesOnlyLastConfigAndMessage(): void
    {
        $sqsClientStub = new SqsClientStub();
        $transportFactory = new SqsQueueTransportFactoryStub($sqsClientStub);
        $client = new NotificationClient($this->getConfigurators(), $transportFactory);
        $secondConfig = Config::fromArray([
            ...self::$defaultConfig,
            'externalId' => 'another-provider',
            'queueUrl' => 'https://sqs.another-queue',
        ]);
        $client->withConfig(Config::fromArray(self::$defaultConfig))
            ->send(RealTimeMessage::create([
                'some-key' => 'some-value',
            ], ['some-topic'], MessageType::Flash)->setIdempotencyKey('some-idempotency-key'));

        $client->withConfig($secondConfig)
            ->send(RealTimeMessage::create([
                'another-key' => 'another-value',
            ], ['another-topic']));

        self::assertSame($secondConfig, $transportFactory->getLastConfig());
        self::assertEquals(
            [
                'MessageAttributes' => [
                    'provider' => [
                        'DataType' => 'String',
                        'StringValue' => 'another-provider',
                    ],
                    'type' => [
                        'DataType' => 'String',
                        'StringValue' => 'real_time',
                    ],
                ],
                'MessageBody' => '{"body":"{\"another-key\":\"another-value\"}","topics":["another-topic"]}',
                'QueueUrl' => 'https://sqs.another-queue',
            ],
            $sqsClientStub->getCalls()[1]
        );
    }

    public function testSendWithIdempotencyKey(): void
    {
        $config = Config::fromArray(self::$defaultConfig);
        $sqsClientStub = new SqsClientStub();
        $client = $this->getNotificationClient($sqsClientStub);

        $client->withConfig($config)
            ->send(RealTimeMessage::create([
                'name' => 'nathan',
            ], ['topic'])->setIdempotencyKey('my-idempotency-key'));

        $expected = [
            'QueueUrl' => self::$defaultConfig['queueUrl'],
            'MessageAttributes' => [
                'idempotencyKey' => [
                    'DataType' => 'String',
                    'StringValue' => 'my-idempotency-key',
                ],
                'provider' => [
                    'DataType' => 'String',
                    'StringValue' => self::$defaultConfig['externalId'],
                ],
                'type' => [
                    'DataType' => 'String',
                    'StringValue' => MessageType::RealTime->value,
                ],
            ],
            'MessageBody' => '{"body":"{\"name\":\"nathan\"}","topics":["topic"]}',
        ];

        self::assertEquals($expected, $sqsClientStub->getCalls()[0]);
    }

    public function testUpdateMessagesStatusSuccessful(): void
    {
        $config = Config::fromArray(self::$defaultConfig);
        $httpClientStub = new HttpClientStub();
        $client = $this->getNotificationClient(null, $httpClientStub)
            ->withConfig($config);

        $client->updateMessagesStatus(['message-id', 'another-message-id'], MessageStatus::Received);

        $expectedOptions = [
            'json' => [
                'messages' => ['message-id', 'another-message-id'],
                'status' => 'received',
            ],
            'auth_basic' => [$config->getApiKey()],
            'headers' => [
                'Accept' => 'application/json',
            ],
        ];

        self::assertSame('PUT', $httpClientStub->getMethod());
        self::assertSame($config->getApiUrl() . 'messages', $httpClientStub->getUrl());
        self::assertEquals($expectedOptions, $httpClientStub->getOptions());
    }

    /**
     * @return iterable<\EonX\EasyNotification\Configurator\QueueMessageConfiguratorInterface>
     */
    private function getConfigurators(): iterable
    {
        yield new RealTimeBodyQueueMessageConfigurator();
        yield new TypeQueueMessageConfigurator();
        yield new ProviderHeaderQueueMessageConfigurator();
        yield new QueueUrlQueueMessageConfigurator();
        yield new IdempotencyKeyQueueMessageConfigurator();
    }

    private function getNotificationClient(
        ?SqsClientStub $sqsClientStub = null,
        ?HttpClientInterface $httpClient = null,
    ): NotificationClientInterface {
        $transportFactory = new SqsQueueTransportFactoryStub($sqsClientStub ?? new SqsClientStub());

        return new NotificationClient($this->getConfigurators(), $transportFactory, $httpClient);
    }
}
