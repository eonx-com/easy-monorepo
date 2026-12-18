<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Math\Helper;

final class NumericStringHelper
{
    public const string WHITESPACE_CHARACTERS = " \t\n\r\v\f";

    private const int EXPONENT_LIMIT = 1000;

    private const string EXPONENT_NOTATION_PATTERN = '/^([+-]?(?:\d+\.?\d*|\.\d+))[eE]([+-]?\d+)\z/';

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

        if ($exponent >= 0) {
            return $normalized;
        }

        $isNegative = \str_starts_with($mantissa, '-');
        $unsignedMantissa = \ltrim($mantissa, '+-');

        if (\trim($unsignedMantissa, '0.') === '') {
            return '0';
        }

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

        $roundingScale = \max(0, $precision + 1);
        $substitute = \bcmul($digit, \bcpow('10', (string) -($precision + 1), $roundingScale), $roundingScale);

        return $isNegative ? '-' . $substitute : $substitute;
    }
}
