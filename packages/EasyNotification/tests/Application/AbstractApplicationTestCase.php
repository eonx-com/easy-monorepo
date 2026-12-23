<?php
declare(strict_types=1);

namespace EonX\EasyNotification\Tests\Application;

use Aws\MockHandler;
use EonX\EasyNotification\Message\PushMessage;
use EonX\EasyNotification\Message\RealTimeMessage;
use EonX\EasyNotification\Message\SlackMessage;
use EonX\EasyNotification\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasyNotification\ValueObject\Config;
use EonX\EasyTest\Common\Trait\ContainerServiceTrait;
use EonX\EasyTest\HttpClient\Trait\HttpClientUnitTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;

abstract class AbstractApplicationTestCase extends KernelTestCase
{
    use ContainerServiceTrait;
    use HttpClientUnitTestTrait;

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();

        $filesystem = new Filesystem();
        $varDir = __DIR__ . '/../Fixture/app/var';

        if ($filesystem->exists($varDir)) {
            $filesystem->remove($varDir);
        }
    }

    /**
     * @see \EonX\EasyNotification\Tests\Application\Bundle\EasyNotificationBundleTest::testSendSignsMessageBody
     * @see \EonX\EasyNotification\Tests\Unit\Laravel\EasyNotificationApplicationTest::testSendSignsMessageBody
     */
    public static function provideMessages(): iterable
    {
        yield 'Push message' => [
            'message' => PushMessage::create('some-device', 'some-token', [
                'some-key' => 'some-value',
            ]),
            'expectedBody' => '{"body":"{\"some-key\":\"some-value\"}","device":"some-device","token":"some-token"}',
            'expectedSignature' => '6293b68b92d1e7d1f8c3ec15108bd3d55b98e59db08fe3d2d17da5db197c8297',
            'expectedType' => 'push',
        ];

        yield 'Real time message' => [
            'message' => RealTimeMessage::create([
                'some-key' => 'some-value',
            ], ['some-topic']),
            'expectedBody' => '{"body":"{\"some-key\":\"some-value\"}","topics":["some-topic"]}',
            'expectedSignature' => '54a6a2d8aad6fdceea2339fb6f07b09ab967d3b5d9a9a13d010a2c405616818b',
            'expectedType' => 'real_time',
        ];

        yield 'Slack message' => [
            'message' => SlackMessage::create('some-channel', 'some-text', [
                'some-key' => 'some-value',
            ]),
            'expectedBody' => '{"some-key":"some-value","channel":"some-channel","text":"some-text"}',
            'expectedSignature' => '8956dd13548f527d401bc156fc8d88c474e5d469bb8a17dd900fa5dd83892c72',
            'expectedType' => 'slack',
        ];
    }

    protected static function arrangeConfigResponse(string $secret): void
    {
        self::arrangeHttpResponse(
            method: 'GET',
            url: 'https://some-api-url.com/providers/some-provider',
            headers: [
                'Accept' => 'application/json',
                'Authorization' => 'Basic c29tZS1hcGkta2V5',
            ],
            responseData: [
                'algorithm' => 'sha256',
                'externalId' => 'some-provider',
                'queueRegion' => 'ap-southeast-2',
                'queueUrl' => 'https://some-queue-url.com',
                'secret' => $secret,
            ]
        );
    }

    protected static function assertSqsMessageSent(
        MockHandler $sqsHandler,
        string $expectedBody,
        string $expectedSignature,
        string $expectedType,
    ): void {
        $command = $sqsHandler->getLastCommand();

        self::assertSame('SendMessage', $command->getName());
        self::assertSame('https://some-queue-url.com', $command['QueueUrl']);
        self::assertSame($expectedBody, $command['MessageBody']);
        self::assertEquals(
            [
                'provider' => [
                    'DataType' => 'String',
                    'StringValue' => 'some-provider',
                ],
                'signature' => [
                    'DataType' => 'String',
                    'StringValue' => $expectedSignature,
                ],
                'type' => [
                    'DataType' => 'String',
                    'StringValue' => $expectedType,
                ],
            ],
            $command['MessageAttributes']
        );
    }

    protected static function createConfig(): Config
    {
        return new Config(
            algorithm: 'sha256',
            apiKey: 'some-api-key',
            apiUrl: 'https://some-api-url.com',
            providerExternalId: 'some-provider',
            queueRegion: 'ap-southeast-2',
            queueUrl: 'https://some-queue-url.com',
            secret: 'some-secret'
        );
    }

    protected static function createKernel(array $options = []): KernelInterface
    {
        return new ApplicationKernel($options['environment'] ?? 'test', false);
    }
}
