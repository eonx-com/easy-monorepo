<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Math\Helper;

use BcMath\Number;
use DivisionByZeroError;
use EonX\EasyUtils\Math\Exception\InvalidDivisionByZeroException;

final readonly class MathHelper implements MathHelperInterface
{
    private const string ROUND_DECIMAL_SEPARATOR = '.';

    private const int ROUND_MODE = \PHP_ROUND_HALF_EVEN;

    private const int ROUND_PRECISION = 0;

    private const string ROUND_THOUSANDS_SEPARATOR = '';

    private const int SCALE = 99;

    private string $decimalSeparator;

    private int $roundMode;

    private int $roundPrecision;

    private int $scale;

    private string $thousandsSeparator;

    /**
     * @param int|null $roundMode [optional] <p>
     * One of PHP_ROUND_HALF_UP,
     * PHP_ROUND_HALF_DOWN,
     * PHP_ROUND_HALF_EVEN, or
     * PHP_ROUND_HALF_ODD.
     * </p>
     */
    public function __construct(
        ?int $roundPrecision = null,
        ?int $roundMode = null,
        ?int $scale = null,
        ?string $decimalSeparator = null,
        ?string $thousandsSeparator = null,
    ) {
        $this->roundPrecision = $roundPrecision ?? self::ROUND_PRECISION;
        $this->roundMode = $roundMode ?? self::ROUND_MODE;
        $this->scale = $scale ?? self::SCALE;
        $this->decimalSeparator = $decimalSeparator ?? self::ROUND_DECIMAL_SEPARATOR;
        $this->thousandsSeparator = $thousandsSeparator ?? self::ROUND_THOUSANDS_SEPARATOR;
    }

    public function abs(string $value, ?int $precision = null, ?int $mode = null): string
    {
        $number = new Number(NumericStringHelper::normalize($value));

        return $this->round(\ltrim((string) $number, '-'), $precision, $mode);
    }

    public function add(string $augend, string $addend, ?int $precision = null, ?int $mode = null): string
    {
        $sum = \bcadd(
            NumericStringHelper::normalize($augend),
            NumericStringHelper::normalize($addend),
            $this->scale
        );

        return $this->round($sum, $precision, $mode);
    }

    public function comp(string $leftOperand, string $rightOperand): int
    {
        return \bccomp(
            NumericStringHelper::normalize($leftOperand),
            NumericStringHelper::normalize($rightOperand),
            $this->scale
        );
    }

    public function compareThat(string $leftOperand): MathComparisonHelperInterface
    {
        return new MathComparisonHelper($leftOperand, $this->scale);
    }

    public function divide(string $dividend, string $divisor, ?int $precision = null, ?int $mode = null): string
    {
        try {
            $value = \bcdiv(
                NumericStringHelper::normalize($dividend),
                NumericStringHelper::normalize($divisor),
                $this->scale
            );
        } catch (DivisionByZeroError $exception) {
            throw new InvalidDivisionByZeroException('Division by 0 is invalid', 0, $exception);
        }

        return $this->round($value, $precision, $mode);
    }

    public function multiply(
        string $multiplicand,
        string $multiplier,
        ?int $precision = null,
        ?int $mode = null,
    ): string {
        $product = \bcmul(
            NumericStringHelper::normalize($multiplicand),
            NumericStringHelper::normalize($multiplier),
            $this->scale
        );

        return $this->round($product, $precision, $mode);
    }

    public function round(string $value, ?int $precision = null, ?int $mode = null): string
    {
        $precision ??= $this->roundPrecision;
        /** @phpstan-var 1|2|3|4 $roundMode */
        $roundMode = $mode ?? $this->roundMode;

        $rounded = \round((float) $value, $precision, $roundMode);

        /** @var numeric-string $formatted */
        $formatted = \number_format($rounded, $precision, $this->decimalSeparator, $this->thousandsSeparator);

        return $formatted;
    }

    public function sub(string $minuend, string $subtrahend, ?int $precision = null, ?int $mode = null): string
    {
        $difference = \bcsub(
            NumericStringHelper::normalize($minuend),
            NumericStringHelper::normalize($subtrahend),
            $this->scale
        );

        return $this->round($difference, $precision, $mode);
    }
}
