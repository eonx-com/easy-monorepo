<?php
declare(strict_types=1);

namespace EonX\EasyUtils\SensitiveData\Sanitizer;

final class JwtStringSanitizer extends AbstractStringSanitizer
{
    /**
     * Compact JWS (3 parts) or JWE (5 parts). AWS ALB adds "=" padding to the parts
     */
    private const string JWT_PATTERN = '/(?:(?<![A-Za-z0-9_-])|(?<=%[0-9A-Fa-f]{2}))eyJ[A-Za-z0-9_-]++' . self::PADDING
        . '\.[A-Za-z0-9_-]*+' . self::PADDING . '\.[A-Za-z0-9_-]*+' . self::PADDING
        . '(?:\.[A-Za-z0-9_-]*+' . self::PADDING . '\.[A-Za-z0-9_-]*+' . self::PADDING . ')?+/';

    private const string PADDING = '(?:=|%3[Dd])*+';

    public function sanitizeString(string $string, string $maskPattern, array $keysToMask): string
    {
        return \preg_replace(self::JWT_PATTERN, $this->escapeForReplacement($maskPattern), $string) ?? $string;
    }
}
