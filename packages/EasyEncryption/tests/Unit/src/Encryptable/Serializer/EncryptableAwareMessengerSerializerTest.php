<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Unit\Encryptable\Serializer;

use EonX\EasyEncryption\Encryptable\Encryptor\ObjectEncryptorInterface;
use EonX\EasyEncryption\Encryptable\Encryptor\StringEncryptorInterface;
use EonX\EasyEncryption\Encryptable\Metadata\EncryptableMetadataInterface;
use EonX\EasyEncryption\Encryptable\Serializer\EncryptableAwareMessengerSerializer;
use EonX\EasyEncryption\Tests\Fixture\App\Message\EncryptableMessage;
use EonX\EasyEncryption\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyEncryption\Tests\Stub\Serializer\BodylessSerializerStub;
use EonX\EasyEncryption\Tests\Unit\AbstractSymfonyTestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\MessageDecodingFailedException;
use UnexpectedValueException;

final class EncryptableAwareMessengerSerializerTest extends AbstractSymfonyTestCase
{
    /**
     * @see packages/EasyEncryption/tests/Fixture/app/config/packages/fully_encrypted_messages
     */
    public function testDecodeThrowsWhenFullyEncryptedMessageHasNoBody(): void
    {
        $sut = $this->getSerializer('fully_encrypted_messages');
        /** @var array{body: string} $encodedEnvelope */
        $encodedEnvelope = \json_decode('{"headers": {"encryption_type": "full"}}', true);

        $this->expectException(MessageDecodingFailedException::class);
        $this->expectExceptionMessage('Encoded envelope should have a "body" value.');

        $sut->decode($encodedEnvelope);
    }

    public function testEncodeSucceedsWithEncryptableMessage(): void
    {
        $sut = $this->getSerializer('test');

        $encodedEnvelope = $sut->encode(new Envelope(new EncryptableMessage('Jane Doe', 'some-reference')));

        self::assertSame(
            [
                'type' => EncryptableMessage::class,
                'encryption_type' => 'partial',
                'encryptable_field_names' => '{"cardHolder":"card_holder"}',
            ],
            $encodedEnvelope['headers'] ?? null
        );
        self::assertStringNotContainsString('Jane Doe', $encodedEnvelope['body']);
        self::assertStringContainsString('some-reference', $encodedEnvelope['body']);
        $message = $sut->decode($encodedEnvelope)
            ->getMessage();
        self::assertInstanceOf(EncryptableMessage::class, $message);
        self::assertSame('Jane Doe', $message->cardHolder);
        self::assertSame('some-reference', $message->reference);
    }

    /**
     * @see packages/EasyEncryption/tests/Fixture/app/config/packages/fully_encrypted_messages
     */
    public function testEncodeSucceedsWithFullyEncryptedMessage(): void
    {
        $sut = $this->getSerializer('fully_encrypted_messages');

        $encodedEnvelope = $sut->encode(new Envelope(new SomeMessage('some-text')));

        self::assertSame(
            [
                'type' => SomeMessage::class,
                'encryption_type' => 'full',
            ],
            $encodedEnvelope['headers'] ?? null
        );
        self::assertStringNotContainsString('some-text', $encodedEnvelope['body']);
        self::assertEquals(new SomeMessage('some-text'), $sut->decode($encodedEnvelope)->getMessage());
    }

    public function testEncodeSucceedsWithNotEncryptedMessage(): void
    {
        $sut = $this->getSerializer('test');

        $encodedEnvelope = $sut->encode(new Envelope(new SomeMessage('some-text')));

        self::assertSame(
            [
                'type' => SomeMessage::class,
            ],
            $encodedEnvelope['headers'] ?? null
        );
        self::assertStringContainsString('some-text', $encodedEnvelope['body']);
        self::assertEquals(new SomeMessage('some-text'), $sut->decode($encodedEnvelope)->getMessage());
    }

    /**
     * @see packages/EasyEncryption/tests/Fixture/app/config/packages/fully_encrypted_messages
     */
    public function testEncodeThrowsWhenEncryptableMessageIsFullyEncrypted(): void
    {
        $sut = $this->getSerializer('fully_encrypted_messages');

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage(\sprintf(
            'The %s message should not be fully encrypted',
            EncryptableMessage::class
        ));

        $sut->encode(new Envelope(new EncryptableMessage('Jane Doe', 'some-reference')));
    }

    public function testEncodeThrowsWhenFullyEncryptedMessageHasNoBody(): void
    {
        self::bootKernel();
        $sut = new EncryptableAwareMessengerSerializer(
            self::getService(StringEncryptorInterface::class),
            self::getService(ObjectEncryptorInterface::class),
            self::getService(EncryptableMetadataInterface::class),
            new BodylessSerializerStub(),
            [SomeMessage::class]
        );

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Encoded envelope should have a "body" value.');

        $sut->encode(new Envelope(new SomeMessage('some-text')));
    }

    private function getSerializer(string $environment): EncryptableAwareMessengerSerializer
    {
        self::bootKernel(['environment' => $environment]);

        return self::getService(EncryptableAwareMessengerSerializer::class);
    }
}
