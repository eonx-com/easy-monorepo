<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Common\Helper;

use EonX\EasyUtils\Common\Helper\UrlHelper;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class UrlHelperTest extends AbstractUnitTestCase
{
    /**
     * @see testUrlSafeBase64DecodeSucceeds
     * @see testUrlSafeBase64EncodeSucceeds
     */
    public static function provideBase64Data(): iterable
    {
        yield 'Without padding' => [
            'decoded' => 'abc',
            'encoded' => 'YWJj',
        ];

        yield 'One padding character is removed' => [
            'decoded' => 'ab',
            'encoded' => 'YWI',
        ];

        yield 'Two padding characters are removed' => [
            'decoded' => 'a',
            'encoded' => 'YQ',
        ];

        yield 'URL-unsafe characters are replaced' => [
            'decoded' => "\xFB\xEF\xFF",
            'encoded' => '--__',
        ];

        yield 'Empty string' => [
            'decoded' => '',
            'encoded' => '',
        ];
    }

    public function testUrlSafeBase64DecodeReturnsEmptyStringWhenInputIsInvalid(): void
    {
        $result = UrlHelper::urlSafeBase64Decode('not base64!');

        self::assertSame('', $result);
    }

    #[DataProvider('provideBase64Data')]
    public function testUrlSafeBase64DecodeSucceeds(string $decoded, string $encoded): void
    {
        $result = UrlHelper::urlSafeBase64Decode($encoded);

        self::assertSame($decoded, $result);
    }

    #[DataProvider('provideBase64Data')]
    public function testUrlSafeBase64EncodeSucceeds(string $decoded, string $encoded): void
    {
        $result = UrlHelper::urlSafeBase64Encode($decoded);

        self::assertSame($encoded, $result);
    }
}
