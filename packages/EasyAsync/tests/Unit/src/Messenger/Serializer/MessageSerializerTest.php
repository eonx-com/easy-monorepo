<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Messenger\Serializer;

use EonX\EasyAsync\Messenger\Decoder\JsonMessageBodyDecoder;
use EonX\EasyAsync\Messenger\Message\NotSupportedMessage;
use EonX\EasyAsync\Messenger\Serializer\MessageSerializer;
use EonX\EasyAsync\Messenger\Stamp\OriginalMessageStamp;
use EonX\EasyAsync\Tests\Stub\Factory\MessageObjectFactoryStub;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;
use RuntimeException;
use stdClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;

final class MessageSerializerTest extends AbstractUnitTestCase
{
    public function testDecodeCreatesMessageFromBodyAndHeaders(): void
    {
        $sut = self::createMessageSerializer();

        $result = $sut->decode([
            'body' => '{"id":1}',
            'headers' => [
                'type' => 'some-type',
            ],
        ]);

        self::assertSame(
            [
                'body' => [
                    'id' => 1,
                ],
                'headers' => [
                    'type' => 'some-type',
                ],
                'originalBody' => '{"id":1}',
                'type' => 'some-type',
            ],
            (array) $result->getMessage()
        );
        self::assertNull($result->last(RedeliveryStamp::class));
    }

    public function testDecodeCreatesMessageWithoutHeaders(): void
    {
        $sut = self::createMessageSerializer();

        $result = $sut->decode([
            'body' => '{"id":1}',
        ]);

        self::assertSame(
            [
                'body' => [
                    'id' => 1,
                ],
                'headers' => [],
                'originalBody' => '{"id":1}',
                'type' => 'some-default-type',
            ],
            (array) $result->getMessage()
        );
    }

    public function testDecodeCreatesNotSupportedMessageWhenFactoryFails(): void
    {
        $sut = self::createMessageSerializer();

        $result = $sut->decode([
            'body' => '',
            'headers' => [
                'type' => 'some-type',
            ],
        ]);

        $message = $result->getMessage();
        self::assertInstanceOf(NotSupportedMessage::class, $message);
        self::assertSame('', $message->getEnvelope()->getOriginalBody());
        self::assertSame(
            [
                'type' => 'some-type',
            ],
            $message->getEnvelope()
                ->getHeaders()
        );
        self::assertSame('Some unsupported body', $message->getThrowable()?->getMessage());
    }

    public function testEncodeReturnsOriginalMessage(): void
    {
        $sut = self::createMessageSerializer();
        $encodedEnvelope = [
            'body' => '{"id":1}',
            'headers' => [
                'type' => 'some-type',
            ],
        ];

        $result = $sut->encode($sut->decode($encodedEnvelope));

        self::assertSame($encodedEnvelope, $result);
    }

    public function testEncodeReturnsOriginalMessageOfNotSupportedMessage(): void
    {
        $sut = self::createMessageSerializer();
        $encodedEnvelope = [
            'body' => 'some-text',
            'headers' => [
                'type' => 'some-type',
            ],
        ];

        $result = $sut->encode($sut->decode($encodedEnvelope));

        self::assertSame($encodedEnvelope, $result);
    }

    public function testEncodeThrowsExceptionWithoutOriginalMessageStamp(): void
    {
        $sut = self::createMessageSerializer();
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid envelope missing original message stamp');

        $sut->encode(new Envelope(new stdClass()));
    }

    public function testRetryCountIsKeptBetweenEncodeAndDecode(): void
    {
        $sut = self::createMessageSerializer();
        $envelope = new Envelope(new stdClass(), [
            new OriginalMessageStamp('{"id":1}', [
                'type' => 'some-type',
            ]),
            new RedeliveryStamp(2),
        ]);

        $encodedEnvelope = $sut->encode($envelope);
        $result = $sut->decode($encodedEnvelope);

        self::assertSame(
            [
                'body' => '{"id":1}',
                'headers' => [
                    'type' => 'some-type',
                    'retry' => 2,
                ],
            ],
            $encodedEnvelope
        );
        self::assertSame(2, $result->last(RedeliveryStamp::class)?->getRetryCount());
    }

    private static function createMessageSerializer(): MessageSerializer
    {
        return new MessageSerializer(new JsonMessageBodyDecoder(), new MessageObjectFactoryStub());
    }
}
