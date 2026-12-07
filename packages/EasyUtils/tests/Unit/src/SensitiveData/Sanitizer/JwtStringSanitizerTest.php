<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\SensitiveData\Sanitizer;

use EonX\EasyUtils\SensitiveData\Sanitizer\JwtStringSanitizer;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

final class JwtStringSanitizerTest extends AbstractUnitTestCase
{
    private const string JWS = 'eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIxMjMifQ.c2lnbmF0dXJl';

    /**
     * @see testSanitizeString
     */
    public static function provideStrings(): iterable
    {
        yield 'JWS in text' => [
            'input' => 'Invalid token ' . self::JWS . '.',
            'expectedOutput' => 'Invalid token *REDACTED*.',
        ];
        yield 'JWS in URL query' => [
            'input' => 'https://example.com/callback?code=' . self::JWS . '&state=abc',
            'expectedOutput' => 'https://example.com/callback?code=*REDACTED*&state=abc',
        ];
        yield 'JWS in JSON' => [
            'input' => '{"value":"' . self::JWS . '","keep":"value"}',
            'expectedOutput' => '{"value":"*REDACTED*","keep":"value"}',
        ];
        yield 'Two tokens' => [
            'input' => self::JWS . ' ' . self::JWS,
            'expectedOutput' => '*REDACTED* *REDACTED*',
        ];
        yield 'JWE with empty encrypted key' => [
            'input' => 'eyJhbGciOiJkaXIiLCJlbmMiOiJBMjU2R0NNIn0..aXY.Y2lwaGVydGV4dA.dGFn',
            'expectedOutput' => '*REDACTED*',
        ];
        yield 'Unsecured JWS with empty signature' => [
            'input' => 'eyJhbGciOiJub25lIn0.eyJzdWIiOiIxMjMifQ.',
            'expectedOutput' => '*REDACTED*',
        ];
        yield 'Parts with padding' => [
            'input' => 'eyJhbGciOiJFUzI1NiJ9.eyJzdWIiOiIxMjMifQ==.c2lnbmF0dXJl==;',
            'expectedOutput' => '*REDACTED*;',
        ];
        yield 'URL-encoded padding' => [
            'input' => '?code=eyJhbGciOiJFUzI1NiJ9.eyJzdWIiOiIxMjMifQ%3D%3D.c2lnbmF0dXJl%3d%3d&state=abc',
            'expectedOutput' => '?code=*REDACTED*&state=abc',
        ];
        yield 'After URL-encoded characters' => [
            'input' => '?code=%20' . self::JWS . '&state=%22' . self::JWS . '%22',
            'expectedOutput' => '?code=%20*REDACTED*&state=%22*REDACTED*%22',
        ];
        yield 'Base64 JSON without dots' => [
            'input' => 'eyJzdWIiOiIxMjMifQ',
            'expectedOutput' => 'eyJzdWIiOiIxMjMifQ',
        ];
        yield 'Two parts only' => [
            'input' => 'eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIxMjMifQ',
            'expectedOutput' => 'eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIxMjMifQ',
        ];
        yield 'Token-like text inside a longer word' => [
            'input' => 'abc' . self::JWS,
            'expectedOutput' => 'abc' . self::JWS,
        ];
        yield 'Host name' => [
            'input' => 'https://example.com.au/path',
            'expectedOutput' => 'https://example.com.au/path',
        ];
    }

    #[DataProvider('provideStrings')]
    public function testSanitizeString(string $input, string $expectedOutput): void
    {
        $sanitizer = new JwtStringSanitizer();

        $result = $sanitizer->sanitizeString($input, '*REDACTED*', []);

        self::assertSame($expectedOutput, $result);
    }

    /**
     * Patterns compiled earlier in the process keep their JIT code and can still match under these limits,
     * so the test runs in its own process where no pattern of the sanitizer is compiled yet
     */
    #[RunInSeparateProcess]
    public function testSanitizeStringKeepsStringWhenPcreFails(): void
    {
        $sanitizer = new JwtStringSanitizer();
        $string = 'token ' . self::JWS;
        $backtrackLimit = (string) \ini_get('pcre.backtrack_limit');
        $jit = (string) \ini_get('pcre.jit');
        \ini_set('pcre.jit', '0');
        \ini_set('pcre.backtrack_limit', '1');

        try {
            $result = $sanitizer->sanitizeString($string, '*REDACTED*', []);
        } finally {
            \ini_set('pcre.backtrack_limit', $backtrackLimit);
            \ini_set('pcre.jit', $jit);
        }

        self::assertSame($string, $result);
    }

    public function testSanitizeStringMasksTokenAfterLongTokenLikeRun(): void
    {
        $sanitizer = new JwtStringSanitizer();
        $run = 'eyJ' . \str_repeat('a', 1048576);

        $result = $sanitizer->sanitizeString($run . ' ' . self::JWS, '*REDACTED*', []);

        self::assertSame($run . ' *REDACTED*', $result);
    }

    public function testSanitizeStringUsesMaskPatternLiterally(): void
    {
        $sanitizer = new JwtStringSanitizer();

        $result = $sanitizer->sanitizeString('token ' . self::JWS, '$1\\0', []);

        self::assertSame('token $1\\0', $result);
    }
}
