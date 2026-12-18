<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Math\Helper;

final class NumericStringHelper
{
    public const string WHITESPACE_CHARACTERS = " \t\n\r\v\f";

    private const int EXPONENT_DIGIT_LIMIT = 9;

    private const int EXPONENT_LIMIT = 1000;

    private const string EXPONENT_NOTATION_PATTERN = '/^([+-]?+(?:\d++\.?+\d*+|\.\d++))[eE]([+-]?+\d++)\z/';

    private const int EXPONENT_OVERFLOW = 1_000_000_000;

    /**
     * @return ($value is numeric-string ? numeric-string : string)
     */
    public static function normalize(string $value): string
    {
        if (\is_numeric($value)) {
            $value = \trim($value, self::WHITESPACE_CHARACTERS);
        }

        if (\strpbrk($value, 'eE') === false) {
            return $value;
        }

        if (\preg_match(self::EXPONENT_NOTATION_PATTERN, $value, $matches) !== 1) {
            return $value;
        }

        $mantissa = $matches[1];
        $exponent = self::parseExponent($matches[2]);

        if (\is_numeric($mantissa) === false) {
            return $value;
        }

        if (\abs($exponent) > self::EXPONENT_LIMIT) {
            return \trim(\ltrim($mantissa, '+-'), '0.') === '' ? '0' : $value;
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
        if (\is_numeric($value)) {
            $value = \trim($value, self::WHITESPACE_CHARACTERS);
        }

        $normalized = self::normalize($value);

        if (
            $normalized !== $value
            || \strpbrk($value, 'eE') === false
            || \preg_match(self::EXPONENT_NOTATION_PATTERN, $value, $matches) !== 1
        ) {
            return $normalized;
        }

        $mantissa = $matches[1];
        $exponent = self::parseExponent($matches[2]);

        if ($exponent >= 0) {
            return $normalized;
        }

        $isNegative = \str_starts_with($mantissa, '-');
        $unsignedMantissa = \ltrim($mantissa, '+-');

        $mantissaParts = \explode('.', $unsignedMantissa, 2);
        $integerDigitCount = \strlen(\ltrim($mantissaParts[0], '0'));
        $fraction = $mantissaParts[1] ?? '';
        $mantissaOrder = $integerDigitCount > 0
            ? $integerDigitCount
            : \strlen(\ltrim($fraction, '0')) - \strlen($fraction);
        $halfUnitOrder = -$precision - $exponent;

        if ($mantissaOrder > $halfUnitOrder) {
            return $normalized;
        }

        $digit = '1';

        if ($mantissaOrder === $halfUnitOrder) {
            $significantDigits = \ltrim($mantissaParts[0] . $fraction, '0');
            $digit = match (true) {
                $significantDigits[0] < '5' => '1',
                $significantDigits[0] > '5' || \trim(\substr($significantDigits, 1), '0') !== '' => '6',
                default => '5',
            };
        }

        $substitute = match (true) {
            $precision >= 0 => '0.' . \str_repeat('0', $precision) . $digit,
            $digit === '1' => '0.1',
            default => $digit . \str_repeat('0', -($precision + 1)),
        };

        return $isNegative ? '-' . $substitute : $substitute;
    }

    private static function parseExponent(string $exponent): int
    {
        $digits = \ltrim(\ltrim($exponent, '+-'), '0');

        if (\strlen($digits) > self::EXPONENT_DIGIT_LIMIT) {
            return \str_starts_with($exponent, '-') ? -self::EXPONENT_OVERFLOW : self::EXPONENT_OVERFLOW;
        }

        return (int) $exponent;
    }
}
