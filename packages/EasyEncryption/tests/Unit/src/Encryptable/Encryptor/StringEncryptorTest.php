<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Unit\Encryptable\Encryptor;

use EonX\EasyEncryption\Common\Encryptor\Encryptor;
use EonX\EasyEncryption\Common\Encryptor\EncryptorInterface;
use EonX\EasyEncryption\Common\Factory\DefaultEncryptionKeyFactory;
use EonX\EasyEncryption\Common\Provider\DefaultEncryptionKeyProvider;
use EonX\EasyEncryption\Encryptable\Encryptor\StringEncryptor;
use EonX\EasyEncryption\Tests\Stub\Resolver\EncryptionKeyResolverStub;
use EonX\EasyEncryption\Tests\Unit\AbstractSymfonyTestCase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

final class StringEncryptorTest extends AbstractSymfonyTestCase
{
    /**
     * @see testItSucceedsWithLongText
     */
    public static function provideLongText(): iterable
    {
        yield 'a text in latin' => [
            'text' => 'text-to-encrypt',
            'maxChunkSize' => 6,
            'expectedChunksCount' => 3,
        ];

        yield 'a text in cyrillic' => [
            'text' => 'абвгдеёжзийклмн',
            'maxChunkSize' => 6,
            'expectedChunksCount' => 5,
        ];

        yield 'a text with emoji' => [
            'text' => 'Hello 👋🏻How are you? 🙂',
            'maxChunkSize' => 25,
            'expectedChunksCount' => 2,
        ];
    }

    /**
     * @see testItSucceedsWithMultibyteCharacterCutBetweenChunks
     */
    public static function provideMultibyteText(): iterable
    {
        $texts = [
            'a 2-byte character' => 'José, café, naïve',
            'a 3-byte character' => 'It’s the “best” offer',
            'a 4-byte character' => 'Hello 👋🏻 there 🙂',
            'a serialized string' => \serialize(['body' => '<p>It’s José’s café</p>']),
        ];

        foreach ($texts as $name => $text) {
            // Chunks are cut by bytes, so every size from 1 to 7 cuts some multibyte character
            for ($maxChunkSize = 1; $maxChunkSize <= 7; $maxChunkSize++) {
                yield \sprintf('%s, max chunk size %d', $name, $maxChunkSize) => [
                    'text' => $text,
                    'maxChunkSize' => $maxChunkSize,
                ];
            }
        }
    }

    /**
     * @see testItSucceedsWithShortText
     */
    public static function provideShortText(): iterable
    {
        yield 'a text that smaller than the chunk size' => [
            'text' => 'text-to-encrypt',
            'maxChunkSize' => 20,
        ];

        yield 'a text that equals to the chunk size' => [
            'text' => 'text-to-encrypt',
            'maxChunkSize' => 15,
        ];
    }

    public function testItSucceedsWithKeyThatIsNotDefault(): void
    {
        $keyFactory = new DefaultEncryptionKeyFactory();
        $keyResolver = new EncryptionKeyResolverStub([
            'some-default-key' => 'key-must-be-exactly-32-byte-long',
            'some-key' => 'another-key-of-exactly-32-bytes-',
        ]);
        $encryptor = new Encryptor(
            $keyFactory,
            new DefaultEncryptionKeyProvider($keyFactory, [$keyResolver]),
            'some-default-key'
        );
        $sut = new StringEncryptor($encryptor, 'some-key', 100);

        $encryptedText = $sut->encrypt('some-text');

        self::assertSame('some-key', $encryptedText->encryptionKeyName);
        self::assertSame('some-key', $encryptor->decrypt($encryptedText->value)->getKeyName());
    }

    #[DataProvider('provideLongText')]
    public function testItSucceedsWithLongText(string $text, int $maxChunkSize, int $expectedChunksCount): void
    {
        $encryptor = self::getService(EncryptorInterface::class);
        $sut = new StringEncryptor($encryptor, 'app', $maxChunkSize);

        $encryptedText = $sut->encrypt($text);
        $decryptedText = $sut->decrypt($encryptedText->value);

        self::assertSame($text, $decryptedText);
        self::assertSame('app', $encryptedText->encryptionKeyName);
        self::assertTrue(\str_starts_with($encryptedText->value, 'chunked:'));
        self::assertCount($expectedChunksCount, \explode(',', $encryptedText->value));
    }

    #[DataProvider('provideMultibyteText')]
    public function testItSucceedsWithMultibyteCharacterCutBetweenChunks(string $text, int $maxChunkSize): void
    {
        $encryptor = self::getService(EncryptorInterface::class);
        $sut = new StringEncryptor($encryptor, 'app', $maxChunkSize);

        $decryptedText = $sut->decrypt($sut->encrypt($text)->value);

        self::assertSame($text, $decryptedText);
    }

    #[DataProvider('provideShortText')]
    public function testItSucceedsWithShortText(string $text, int $maxChunkSize): void
    {
        $encryptor = self::getService(EncryptorInterface::class);
        $sut = new StringEncryptor($encryptor, 'app', $maxChunkSize);

        $encryptedText = $sut->encrypt($text);
        $decryptedText = $sut->decrypt($encryptedText->value);

        self::assertSame($text, $decryptedText);
        self::assertSame('app', $encryptedText->encryptionKeyName);
        self::assertFalse(\str_starts_with($encryptedText->value, 'chunked:'));
        self::assertFalse(\str_contains($encryptedText->value, ','));
    }

    public function testItThrowsWhenMaxChunkSizeIsLessThanOne(): void
    {
        $encryptor = self::getService(EncryptorInterface::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Max chunk size must be greater or equal to 1.');

        new StringEncryptor($encryptor, 'app', 0);
    }
}
