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
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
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

        $client->getMessages(['topic'], [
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
                'topic' => ['topic'],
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

        $client->updateMessagesStatus(['message-id'], MessageStatus::Read);

        $expectedOptions = [
            'json' => [
                'messages' => ['message-id'],
                'status' => MessageStatus::Read->value,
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
