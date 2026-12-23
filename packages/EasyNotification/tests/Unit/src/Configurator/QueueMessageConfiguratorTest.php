<?php
declare(strict_types=1);

namespace EonX\EasyNotification\Tests\Unit\Configurator;

use EonX\EasyNotification\Configurator\IdempotencyKeyQueueMessageConfigurator;
use EonX\EasyNotification\Configurator\ProviderHeaderQueueMessageConfigurator;
use EonX\EasyNotification\Configurator\PushBodyQueueMessageConfigurator;
use EonX\EasyNotification\Configurator\QueueMessageConfiguratorInterface;
use EonX\EasyNotification\Configurator\QueueUrlQueueMessageConfigurator;
use EonX\EasyNotification\Configurator\RealTimeBodyQueueMessageConfigurator;
use EonX\EasyNotification\Configurator\SignatureQueueMessageConfigurator;
use EonX\EasyNotification\Configurator\SlackBodyQueueMessageConfigurator;
use EonX\EasyNotification\Configurator\TypeQueueMessageConfigurator;
use EonX\EasyNotification\Enum\MessageHeader;
use EonX\EasyNotification\Enum\MessageType;
use EonX\EasyNotification\Message\MessageInterface;
use EonX\EasyNotification\Message\PushMessage;
use EonX\EasyNotification\Message\QueueMessage;
use EonX\EasyNotification\Message\QueueMessageInterface;
use EonX\EasyNotification\Message\RealTimeMessage;
use EonX\EasyNotification\Message\SlackMessage;
use EonX\EasyNotification\Tests\Stub\Message\MessageStub;
use EonX\EasyNotification\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyNotification\ValueObject\Config;
use Error;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QueueMessageConfiguratorTest extends AbstractUnitTestCase
{
    /**
     * @see testConfigure
     */
    public static function provideConfigureData(): iterable
    {
        yield 'IdempotencyKey with PushMessage' => [
            new IdempotencyKeyQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            PushMessage::create('device', 'token')->setIdempotencyKey('my-idempotency-key'),
            static function (QueueMessageInterface $queueMessage): void {
                self::assertEquals(
                    [
                        MessageHeader::IdempotencyKey->value => 'my-idempotency-key',
                    ],
                    $queueMessage->getHeaders()
                );
            },
        ];

        yield 'IdempotencyKey with RealTimeMessage' => [
            new IdempotencyKeyQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            RealTimeMessage::create([], ['nathan'])->setIdempotencyKey('my-idempotency-key'),
            static function (QueueMessageInterface $queueMessage): void {
                self::assertEquals(
                    [
                        MessageHeader::IdempotencyKey->value => 'my-idempotency-key',
                    ],
                    $queueMessage->getHeaders()
                );
            },
        ];

        yield 'IdempotencyKey with message without key' => [
            new IdempotencyKeyQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            PushMessage::create('device', 'token'),
            static function (QueueMessageInterface $queueMessage): void {
                self::assertSame([], $queueMessage->getHeaders());
            },
        ];

        yield 'IdempotencyKey with not idempotency key aware message' => [
            new IdempotencyKeyQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            new SlackMessage('channel', 'text'),
            static function (QueueMessageInterface $queueMessage): void {
                self::assertSame([], $queueMessage->getHeaders());
            },
        ];

        yield 'Provider Header' => [
            new ProviderHeaderQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            new RealTimeMessage([]),
            static function (QueueMessageInterface $queueMessage): void {
                self::assertEquals(
                    [
                        MessageHeader::Provider->value => static::$defaultConfig['externalId'],
                    ],
                    $queueMessage->getHeaders()
                );
            },
        ];

        yield 'PushBody with not Push message' => [
            new PushBodyQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            new SlackMessage('some-channel', 'some-text'),
            static function (QueueMessageInterface $queueMessage): void {
                self::assertSame('some-body', $queueMessage->getBody());
            },
            new QueueMessage()
                ->setBody('some-body'),
        ];

        yield 'PushBody' => [
            new PushBodyQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            new PushMessage('some-device', 'some-token', [
                'some-key' => 'some-value',
            ]),
            static function (QueueMessageInterface $queueMessage): void {
                self::assertSame(
                    '{"body":"{\"some-key\":\"some-value\"}","device":"some-device","token":"some-token"}',
                    $queueMessage->getBody()
                );
            },
        ];

        yield 'Queue URL' => [
            new QueueUrlQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            new RealTimeMessage([]),
            static function (QueueMessageInterface $queueMessage): void {
                self::assertEquals(static::$defaultConfig['queueUrl'], $queueMessage->getQueueUrl());
            },
        ];

        yield 'RealTimeBody with not RealTime message' => [
            new RealTimeBodyQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            new MessageStub([]),
            static function (QueueMessageInterface $queueMessage, TestCase $testCase): void {
                $testCase->expectException(Error::class);
                $queueMessage->getBody();
            },
        ];

        yield 'RealTimeBody' => [
            new RealTimeBodyQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            new RealTimeMessage([
                'name' => 'nathan',
            ], ['nathan', 'pavel']),
            static function (QueueMessageInterface $queueMessage): void {
                $expected = '{"body":"{\"name\":\"nathan\"}","topics":["nathan","pavel"]}';

                self::assertEquals($expected, $queueMessage->getBody());
            },
        ];

        yield 'Signature with empty body' => [
            new SignatureQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            new RealTimeMessage([]),
            static function (QueueMessageInterface $queueMessage): void {
                self::assertFalse(isset($queueMessage->getHeaders()[MessageHeader::Signature->value]));
            },
            new QueueMessage()
                ->setBody(''),
        ];

        yield 'Signature' => [
            new SignatureQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            new RealTimeMessage([]),
            static function (QueueMessageInterface $queueMessage): void {
                $hash = \hash_hmac(static::$defaultConfig['algorithm'], 'my-body', static::$defaultConfig['secret']);
                $signature = $queueMessage->getHeaders()[MessageHeader::Signature
                    ->value];

                self::assertTrue(\hash_equals($hash, $signature));
            },
            new QueueMessage()
                ->setBody('my-body'),
        ];

        yield 'Signature with algorithm of config' => [
            new SignatureQueueMessageConfigurator(),
            Config::fromArray([
                ...static::$defaultConfig,
                'algorithm' => 'sha512',
            ]),
            new RealTimeMessage([]),
            static function (QueueMessageInterface $queueMessage): void {
                self::assertSame(
                    '63f0b417e16d941913e72dcebe249c9fe3020b4360bca2ffe5bd45f1d1ab3a4e'
                    . 'ca8a45a8da97359c29e660775c84ef9481a4df2d47e51fbb7da600a78bf0f389',
                    $queueMessage->getHeaders()['signature']
                );
            },
            new QueueMessage()
                ->setBody('my-body'),
        ];

        yield 'Signature with whitespace around body' => [
            new SignatureQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            new RealTimeMessage([]),
            static function (QueueMessageInterface $queueMessage): void {
                self::assertSame('my-body', $queueMessage->getBody());
                self::assertSame(
                    '522144d96a098892c15dfa32728dd75f0b2353c1497799205c75557930d79f49',
                    $queueMessage->getHeaders()['signature']
                );
            },
            new QueueMessage()
                ->setBody("  my-body\n"),
        ];

        yield 'Type with RealTimeMessage' => [
            new TypeQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            new RealTimeMessage([]),
            static function (QueueMessageInterface $queueMessage): void {
                self::assertEquals(
                    MessageType::RealTime->value,
                    $queueMessage->getHeaders()[MessageHeader::Type
                        ->value]
                );
            },
            new QueueMessage()
                ->setBody('my-body'),
        ];

        yield 'SlackBody with not Slack message' => [
            new SlackBodyQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            new MessageStub([]),
            static function (QueueMessageInterface $queueMessage, TestCase $testCase): void {
                $testCase->expectException(Error::class);
                $queueMessage->getBody();
            },
        ];

        yield 'SlackBody' => [
            new SlackBodyQueueMessageConfigurator(),
            Config::fromArray(static::$defaultConfig),
            new SlackMessage('channel', 'text'),
            static function (QueueMessageInterface $queueMessage): void {
                $expected = '{"channel":"channel","text":"text"}';

                self::assertEquals($expected, $queueMessage->getBody());
            },
        ];
    }

    #[DataProvider('provideConfigureData')]
    public function testConfigure(
        QueueMessageConfiguratorInterface $configurator,
        Config $config,
        MessageInterface $message,
        callable $test,
        ?QueueMessageInterface $queueMessage = null,
    ): void {
        $test($configurator->configure($config, $queueMessage ?? new QueueMessage(), $message), $this);
    }
}
