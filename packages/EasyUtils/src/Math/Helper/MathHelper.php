<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Math\Helper;

use BcMath\Number;
use DivisionByZeroError;
use EonX\EasyUtils\Math\Exception\InvalidDivisionByZeroException;
use RoundingMode;
use ValueError;

final readonly class MathHelper implements MathHelperInterface
{
    private const int PRECISION_LIMIT = 1_000_000;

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
     * PHP_ROUND_HALF_EVEN,
     * PHP_ROUND_HALF_ODD, or
     * 5 (ceiling), 6 (floor), 7 (towards zero), 8 (away from zero).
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

        if (\abs($precision) > self::PRECISION_LIMIT) {
            throw new ValueError(\sprintf(
                'Precision must be between -%d and %d, %d given.',
                self::PRECISION_LIMIT,
                self::PRECISION_LIMIT,
                $precision
            ));
        }

        $rounded = \bcround(
            NumericStringHelper::normalizeForRounding($value, $precision),
            $precision,
            $this->resolveRoundingMode($mode ?? $this->roundMode)
        );

        /** @var numeric-string $formatted */
        $formatted = $this->format($rounded);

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

    private function format(string $rounded): string
    {
        $sign = \str_starts_with($rounded, '-') ? '-' : '';
        [$integerPart, $fractionalPart] = \explode('.', \ltrim($rounded, '-'), 2) + [1 => ''];

        if ($this->thousandsSeparator !== '') {
            $groups = \array_map(\strrev(...), \array_reverse(\str_split(\strrev($integerPart), 3)));
            $integerPart = \implode($this->thousandsSeparator, $groups);
        }

        return $fractionalPart === ''
            ? $sign . $integerPart
            : $sign . $integerPart . $this->decimalSeparator . $fractionalPart;
    }

    private function resolveRoundingMode(int $mode): RoundingMode
    {
        return match ($mode) {
            \PHP_ROUND_HALF_UP => RoundingMode::HalfAwayFromZero,
            \PHP_ROUND_HALF_DOWN => RoundingMode::HalfTowardsZero,
            \PHP_ROUND_HALF_EVEN => RoundingMode::HalfEven,
            \PHP_ROUND_HALF_ODD => RoundingMode::HalfOdd,
            5 => RoundingMode::PositiveInfinity,
            6 => RoundingMode::NegativeInfinity,
            7 => RoundingMode::TowardsZero,
            8 => RoundingMode::AwayFromZero,
            default => throw new ValueError(\sprintf('Round mode must be between 1 and 8, %d given.', $mode)),
        };
    }
}
