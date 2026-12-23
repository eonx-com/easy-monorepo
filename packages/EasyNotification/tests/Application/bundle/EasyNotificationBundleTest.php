<?php
declare(strict_types=1);

namespace EonX\EasyNotification\Tests\Application\Bundle;

use Aws\MockHandler;
use EonX\EasyNotification\Client\NotificationClientInterface;
use EonX\EasyNotification\Message\MessageInterface;
use EonX\EasyNotification\Message\SlackMessage;
use EonX\EasyNotification\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Config\Definition\Exception\InvalidTypeException;

final class EasyNotificationBundleTest extends AbstractApplicationTestCase
{
    use ClockSensitiveTrait;

    /**
     * @see testConfigIsRequestedAgainAfterExpiry
     */
    public static function provideExpiryData(): iterable
    {
        yield 'Default expiry' => [
            'environment' => 'test',
            'expiresAfter' => 3600,
        ];

        /**
         * @see packages/EasyNotification/tests/Fixture/app/config/packages/test_custom_expiry/easy_notification.php
         */
        yield 'Custom expiry' => [
            'environment' => 'test_custom_expiry',
            'expiresAfter' => 60,
        ];
    }

    #[DataProvider('provideExpiryData')]
    public function testConfigIsRequestedAgainAfterExpiry(string $environment, int $expiresAfter): void
    {
        self::bootKernel([
            'environment' => $environment,
        ]);
        $clock = self::mockTime();
        self::arrangeConfigResponse('first-secret');
        self::arrangeConfigResponse('second-secret');
        /** @var \EonX\EasyNotification\Provider\ConfigProviderInterface $sut */
        $sut = self::getService('test.config_provider');

        $firstConfig = $sut->provide('some-api-key', 'some-provider');
        $clock->sleep($expiresAfter - 5);
        $cachedConfig = $sut->provide('some-api-key', 'some-provider');
        $clock->sleep(10);
        $secondConfig = $sut->provide('some-api-key', 'some-provider');

        self::assertSame('first-secret', $firstConfig->getSecret());
        self::assertSame('first-secret', $cachedConfig->getSecret());
        self::assertSame('second-secret', $secondConfig->getSecret());
    }

    /**
     * @see packages/EasyNotification/tests/Fixture/app/config/services_test_custom_configurator.php
     */
    public function testCustomConfiguratorIsAppliedToMessage(): void
    {
        self::bootKernel([
            'environment' => 'test_custom_configurator',
        ]);

        self::getNotificationClient()->send(SlackMessage::create('some-channel'));

        $messageAttributes = self::getService(MockHandler::class)->getLastCommand()['MessageAttributes'];
        self::assertIsArray($messageAttributes);
        self::assertSame(
            [
                'DataType' => 'String',
                'StringValue' => 'some-header-value',
            ],
            $messageAttributes['some-header'] ?? null
        );
    }

    public function testGetMessagesUsesHttpClientOfApplication(): void
    {
        self::arrangeHttpResponse(
            method: 'GET',
            url: 'https://some-api-url.com/messages',
            query: [
                'topic' => ['some-topic'],
            ],
            headers: [
                'Accept' => 'application/json',
                'Authorization' => 'Basic c29tZS1hcGkta2V5',
            ],
            responseData: [
                'items' => ['some-item'],
            ]
        );

        $result = self::getNotificationClient()->getMessages(['some-topic']);

        self::assertSame([
            'items' => ['some-item'],
        ], $result);
    }

    /**
     * @see packages/EasyNotification/tests/Fixture/app/config/packages/test_invalid_expiry/easy_notification.php
     */
    public function testItFailsWhenConfigExpiresAfterIsNotInteger(): void
    {
        $this->expectException(InvalidTypeException::class);
        $this->expectExceptionMessage('Invalid type for path "easy_notification.config_expires_after".');

        self::bootKernel([
            'environment' => 'test_invalid_expiry',
        ]);
    }

    #[DataProvider('provideMessages')]
    public function testSendSignsMessageBody(
        MessageInterface $message,
        string $expectedBody,
        string $expectedSignature,
        string $expectedType,
    ): void {
        self::getNotificationClient()->send($message);

        self::assertSqsMessageSent(
            self::getService(MockHandler::class),
            $expectedBody,
            $expectedSignature,
            $expectedType
        );
    }

    public function testSubscribeInfoRequestUsesApiUrl(): void
    {
        self::arrangeHttpResponse(
            method: 'POST',
            url: 'https://some-api-url.com/providers/some-provider/subscribe-info',
            json: [
                'topics' => ['some-topic', 'another-topic'],
            ],
            headers: [
                'Accept' => 'application/json',
                'Authorization' => 'Basic c29tZS1hcGkta2V5',
            ],
            responseData: [
                'jwt' => 'some-jwt',
                'topics' => ['some-formatted-topic'],
                'url' => 'https://some-subscribe-url.com',
            ]
        );
        /** @var \EonX\EasyNotification\Provider\SubscribeInfoProviderInterface $sut */
        $sut = self::getService('test.subscribe_info_provider');

        $result = $sut->provide('some-api-key', 'some-provider', ['some-topic', 'another-topic']);

        self::assertSame('some-jwt', $result->getJwt());
        self::assertSame(['some-formatted-topic'], $result->getTopics());
        self::assertSame('https://some-subscribe-url.com', $result->getUrl());
    }

    private static function getNotificationClient(): NotificationClientInterface
    {
        /** @var \EonX\EasyNotification\Client\NotificationClientInterface $client */
        $client = self::getService('test.notification_client');

        return $client->withConfig(self::createConfig());
    }
}
