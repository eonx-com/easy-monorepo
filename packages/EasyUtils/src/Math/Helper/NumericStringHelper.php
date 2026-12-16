<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Math\Helper;

final class NumericStringHelper
{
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
}
