<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Messenger\Decoder;

use EonX\EasyAsync\Messenger\Decoder\JsonMessageBodyDecoder;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use UnexpectedValueException;

final class JsonMessageBodyDecoderTest extends AbstractUnitTestCase
{
    /**
     * @see testDecode
     */
    public static function provideDecodeData(): iterable
    {
        yield 'JSON object' => [
            'body' => '{"some-key":{"some-nested-key":1}}',
            'expected' => [
                'some-key' => [
                    'some-nested-key' => 1,
                ],
            ],
        ];

        yield 'Empty body' => [
            'body' => '',
            'expected' => null,
        ];

        yield 'Not JSON' => [
            'body' => 'some-text',
            'expected' => null,
        ];
    }

    #[DataProvider('provideDecodeData')]
    public function testDecode(string $body, ?array $expected): void
    {
        $sut = new JsonMessageBodyDecoder();

        $result = $sut->decode($body);

        self::assertSame($expected, $result);
    }

    public function testDecodeThrowsExceptionForScalar(): void
    {
        $sut = new JsonMessageBodyDecoder();
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Failed to decode message body.');

        $sut->decode('123');
    }
}
