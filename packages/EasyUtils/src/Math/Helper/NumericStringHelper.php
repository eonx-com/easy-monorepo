<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Math\Helper;

final class NumericStringHelper
{
    public const string WHITESPACE_CHARACTERS = " \t\n\r\v\f";

    private const int EXPONENT_LIMIT = 1000;

    private const string EXPONENT_NOTATION_PATTERN = '/^([+-]?(?:\d+\.?\d*|\.\d+))[eE]([+-]?\d+)\z/';

    /**
     * Returns the number of digits after the decimal point of a value in plain (not exponent) notation.
     */
    public static function getFractionLength(string $value): int
    {
        $decimalPointPosition = \strpos($value, '.');

        return $decimalPointPosition === false ? 0 : \strlen($value) - $decimalPointPosition - 1;
    }

    /**
     * @return ($value is numeric-string ? numeric-string : string)
     */
    public static function normalize(string $value): string
    {
        if (\strpbrk($value, 'eE') === false) {
            return $value;
        }

        if (\preg_match(self::EXPONENT_NOTATION_PATTERN, $value, $matches) !== 1) {
            return $value;
        }

        $mantissa = $matches[1];
        $exponent = (int) $matches[2];

        if (\is_numeric($mantissa) === false || \abs($exponent) > self::EXPONENT_LIMIT) {
            return $value;
        }

        $decimalPointPosition = \strpos($mantissa, '.');
        $fractionLength = $decimalPointPosition === false
            ? 0
            : \strlen(\rtrim(\substr($mantissa, $decimalPointPosition + 1), '0'));
        $scale = \max(0, $fractionLength - $exponent);

        return $exponent >= 0
            ? \bcmul($mantissa, \bcpow('10', (string) $exponent), $scale)
            : \bcdiv($mantissa, \bcpow('10', (string) -$exponent), $scale);
    }

    /**
     * @return ($value is numeric-string ? numeric-string : string)
     */
    public static function normalizeForRounding(string $value, int $precision): string
    {
        $normalized = self::normalize($value);

        if ($normalized !== $value || \preg_match(self::EXPONENT_NOTATION_PATTERN, $value, $matches) !== 1) {
            return $normalized;
        }

        $mantissa = $matches[1];
        $exponent = (int) $matches[2];
        $isNegative = \str_starts_with($mantissa, '-');
        $unsignedMantissa = \ltrim($mantissa, '+-');

        if ($exponent >= 0) {
            return $normalized;
        }

        if (\trim($unsignedMantissa, '0.') === '') {
            return '0';
        }

        $integerDigitCount = \strlen(\ltrim(\explode('.', $unsignedMantissa)[0], '0'));

        if ($integerDigitCount + $exponent > -($precision + 1)) {
            return $normalized;
        }

        $smallestValue = \bcpow('10', (string) -($precision + 1), \max(0, $precision + 1));

        return $isNegative ? '-' . $smallestValue : $smallestValue;
    }
}
