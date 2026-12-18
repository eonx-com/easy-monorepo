<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Math\ValueObject;

use EonX\EasyUtils\Math\Helper\BcMathHelper;
use EonX\EasyUtils\Math\Helper\NumericStringHelper;
use RoundingMode;
use Stringable;
use UnexpectedValueException;

final readonly class Number implements Stringable
{
    private const int DEFAULT_PRECISION = 0;

    private const int SCALE = 99;

    private int $precision;

    private string $value;

    public function __construct(int|string|self $value, ?int $precision = null)
    {
        if (\is_string($value)) {
            $value = \trim($value, NumericStringHelper::WHITESPACE_CHARACTERS);
        }
        if ($value instanceof self === false && \is_numeric($value) === false) {
            throw new UnexpectedValueException("Value must be a number but '{$value}' is given.");
        }
        $this->value = (string) $value;
        $this->precision = $precision ?? self::DEFAULT_PRECISION;
    }

    public function __toString(): string
    {
        return $this->round($this->getNormalizedValue(), RoundingMode::HalfEven);
    }

    public static function max(?self ...$values): ?self
    {
        return \array_reduce(
            $values,
            static function (?self $leftOperand = null, ?self $rightOperand = null): ?self {
                if ($leftOperand === null) {
                    return $rightOperand;
                }
                if ($rightOperand === null) {
                    return $leftOperand;
                }

                return $leftOperand->isGreaterThan($rightOperand) ? $leftOperand : $rightOperand;
            }
        );
    }

    public static function min(?self ...$values): ?self
    {
        return \array_reduce(
            $values,
            static function (?self $leftOperand = null, ?self $rightOperand = null): ?self {
                if ($leftOperand === null) {
                    return $rightOperand;
                }
                if ($rightOperand === null) {
                    return $leftOperand;
                }

                return $leftOperand->isLessThan($rightOperand) ? $leftOperand : $rightOperand;
            }
        );
    }

    public function abs(): self
    {
        return new self(\ltrim($this->value, '-'), $this->precision);
    }

    public function add(int|string|float|self $addition): self
    {
        $sum = $this->round(
            BcMathHelper::add($this->getNormalizedValue(), self::toOperand($addition), self::SCALE),
            RoundingMode::HalfAwayFromZero
        );

        return new self($sum, $this->precision);
    }

    /**
     * Returns 0 if the two values are equal, 1 if this value is larger than the $operand value, -1 otherwise.
     */
    public function compare(int|string|float|self $operand): int
    {
        return BcMathHelper::comp($this->getNormalizedValue(), self::toOperand($operand), self::SCALE);
    }

    public function divide(int|string|float|self $divisor): self
    {
        $quotient = $this->round(
            BcMathHelper::divide($this->getNormalizedValue(), self::toOperand($divisor), self::SCALE, $this->precision),
            RoundingMode::HalfAwayFromZero
        );

        return new self($quotient, $this->precision);
    }

    public function getRawValue(): string
    {
        return $this->value;
    }

    public function isEqualTo(int|string|float|self $operand): bool
    {
        return $this->compare($operand) === 0;
    }

    public function isGreaterThan(int|string|float|self $operand): bool
    {
        return $this->compare($operand) === 1;
    }

    public function isGreaterThanOrEqualTo(int|string|float|self $operand): bool
    {
        return $this->compare($operand) >= 0;
    }

    public function isLessThan(int|string|float|self $operand): bool
    {
        return $this->compare($operand) === -1;
    }

    public function isLessThanOrEqualTo(int|string|float|self $operand): bool
    {
        return $this->compare($operand) <= 0;
    }

    public function isNegative(): bool
    {
        return $this->isLessThan(0);
    }

    public function isNegativeOrZero(): bool
    {
        return $this->isLessThanOrEqualTo(0);
    }

    public function isPositive(): bool
    {
        return $this->isGreaterThan(0);
    }

    public function isPositiveOrZero(): bool
    {
        return $this->isGreaterThanOrEqualTo(0);
    }

    public function isZero(): bool
    {
        return $this->isEqualTo(0);
    }

    public function multiply(int|string|float|self $multiplier): self
    {
        $product = $this->round(
            BcMathHelper::multiply($this->getNormalizedValue(), self::toOperand($multiplier), self::SCALE),
            RoundingMode::HalfAwayFromZero
        );

        return new self($product, $this->precision);
    }

    public function subtract(int|string|float|self $subtrahend): self
    {
        $difference = $this->round(
            BcMathHelper::sub($this->getNormalizedValue(), self::toOperand($subtrahend), self::SCALE),
            RoundingMode::HalfAwayFromZero
        );

        return new self($difference, $this->precision);
    }

    public function toMoneyString(bool $truncateZeroCents = true): string
    {
        $value = (string) new self($this->value, 2)
            ->divide(100);

        if ($truncateZeroCents === true && \str_ends_with($value, '.00')) {
            return \substr($value, 0, -3);
        }

        return $value;
    }

    private static function toOperand(int|string|float|self $operand): string
    {
        return $operand instanceof self
            ? $operand->getNormalizedValue()
            : NumericStringHelper::normalize(\trim((string) $operand, NumericStringHelper::WHITESPACE_CHARACTERS));
    }

    private function getNormalizedValue(): string
    {
        return NumericStringHelper::normalize($this->value);
    }

    private function round(string $value, RoundingMode $mode): string
    {
        return \bcround($value, $this->precision, $mode);
    }
}
