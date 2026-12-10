<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Math\Helper;

final class NumericStringHelper
{
    private const int EXPONENT_LIMIT = 1000;

    private const string EXPONENT_NOTATION_PATTERN = '/^([+-]?)(\d*)(?:\.(\d*))?[eE]([+-]?\d+)\z/';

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

        $sign = $matches[1];
        $integerDigits = $matches[2];
        $fractionDigits = $matches[3];
        $exponent = $matches[4];
        $digits = $integerDigits . $fractionDigits;

        if ($digits === '' || \abs((int) $exponent) > self::EXPONENT_LIMIT) {
            return $value;
        }

        $pointPosition = \strlen($integerDigits) + (int) $exponent;

        if ($pointPosition <= 0) {
            $digits = \str_repeat('0', -$pointPosition) . $digits;
            $pointPosition = 0;
        }

        if ($pointPosition > \strlen($digits)) {
            $digits .= \str_repeat('0', $pointPosition - \strlen($digits));
        }

        $integerPart = \ltrim(\substr($digits, 0, $pointPosition), '0');
        $fractionPart = \rtrim(\substr($digits, $pointPosition), '0');

        $result = ($integerPart === '' ? '0' : $integerPart) . ($fractionPart === '' ? '' : '.' . $fractionPart);

        return $sign === '-' && $result !== '0' ? '-' . $result : $result;
    }
}
