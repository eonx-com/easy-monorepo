<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Math\Helper;

/**
 * Runs bcmath operations at a scale that does not lose digits the rounding afterwards needs.
 *
 * bcmath truncates a result at the scale it is given. When the exact result has more fraction digits,
 * the rounding afterwards can go the wrong way, e.g. 2.5 + 1e-100 at scale 99 gives 2.5 and rounds to 2, not 3.
 * The given scale is only a minimum: add, sub, mul and comp use the scale that keeps the result exact,
 * divide adds a sticky digit when the quotient does not fit into the scale.
 *
 * @internal
 */
final class BcMathHelper
{
    /**
     * @param numeric-string $augend
     * @param numeric-string $addend
     *
     * @return numeric-string
     */
    public static function add(string $augend, string $addend, int $minScale): string
    {
        return \bcadd($augend, $addend, self::getAdditionScale($augend, $addend, $minScale));
    }

    /**
     * @param numeric-string $leftOperand
     * @param numeric-string $rightOperand
     */
    public static function comp(string $leftOperand, string $rightOperand, int $minScale): int
    {
        return \bccomp($leftOperand, $rightOperand, self::getAdditionScale($leftOperand, $rightOperand, $minScale));
    }

    /**
     * Returns the quotient truncated at a scale of at least $precision + 1 digits. If the division has a remainder,
     * one more digit 1 (a sticky digit) is added away from zero. The digit tells the rounding at $precision
     * that the exact quotient is a bit larger in magnitude than the truncated one. So a quotient such as
     * 0.5 + 1e-200 is not rounded as an exact half, and a quotient such as 1 + 1e-200 is not rounded as a whole number.
     *
     * @param numeric-string $dividend
     * @param numeric-string $divisor
     *
     * @return numeric-string
     *
     * @throws \DivisionByZeroError
     */
    public static function divide(string $dividend, string $divisor, int $minScale, int $precision): string
    {
        $scale = \max($minScale, $precision + 1, 0);
        $quotient = \bcdiv($dividend, $divisor, $scale);
        $product = \bcmul(
            $quotient,
            $divisor,
            NumericStringHelper::getFractionLength($quotient) + NumericStringHelper::getFractionLength($divisor)
        );

        if (\bccomp($product, $dividend, self::getAdditionScale($product, $dividend, 0)) === 0) {
            return $quotient;
        }

        $stickyDigit = \bcpow('10', (string) -($scale + 1), $scale + 1);
        $isNegative = \str_starts_with($dividend, '-') !== \str_starts_with($divisor, '-');

        return $isNegative
            ? \bcsub($quotient, $stickyDigit, $scale + 1)
            : \bcadd($quotient, $stickyDigit, $scale + 1);
    }

    /**
     * @param numeric-string $multiplicand
     * @param numeric-string $multiplier
     *
     * @return numeric-string
     */
    public static function mul(string $multiplicand, string $multiplier, int $minScale): string
    {
        $scale = \max(
            $minScale,
            NumericStringHelper::getFractionLength($multiplicand) + NumericStringHelper::getFractionLength($multiplier)
        );

        return \bcmul($multiplicand, $multiplier, $scale);
    }

    /**
     * @param numeric-string $minuend
     * @param numeric-string $subtrahend
     *
     * @return numeric-string
     */
    public static function sub(string $minuend, string $subtrahend, int $minScale): string
    {
        return \bcsub($minuend, $subtrahend, self::getAdditionScale($minuend, $subtrahend, $minScale));
    }

    private static function getAdditionScale(string $leftOperand, string $rightOperand, int $minScale): int
    {
        return \max(
            $minScale,
            NumericStringHelper::getFractionLength($leftOperand),
            NumericStringHelper::getFractionLength($rightOperand)
        );
    }
}
