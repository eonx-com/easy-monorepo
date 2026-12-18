<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Math\Helper;

use EonX\EasyUtils\Math\Exception\InvalidDivisionByZeroException;
use EonX\EasyUtils\Math\Helper\MathHelper;
use EonX\EasyUtils\Math\Helper\MathHelperInterface;
use EonX\EasyUtils\Tests\Unit\AbstractMathHelperTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use ValueError;

final class MathHelperTest extends AbstractMathHelperTestCase
{
    /**
     * @see testAbsThrowsExceptionWithInvalidValue
     */
    public static function provideInvalidAbsValueData(): iterable
    {
        yield 'Exponent above the limit' => [
            'value' => '1e1001',
        ];
        yield 'Negative exponent above the limit' => [
            'value' => '1e-1001',
        ];
    }

    /**
     * @see testRoundThrowsExceptionWithInvalidValue
     */
    public static function provideInvalidRoundValueData(): iterable
    {
        yield 'Letters' => [
            'value' => 'abc',
            'precision' => null,
        ];
        yield 'Whitespace inside the number' => [
            'value' => '1 2',
            'precision' => null,
        ];
        yield 'Exponent above the limit' => [
            'value' => '1e1001',
            'precision' => null,
        ];
        yield 'Negative exponent above the limit that matters at the precision' => [
            'value' => '1e-1001',
            'precision' => 1001,
        ];
    }

    /**
     * @see testRoundSucceedsWithNegativeExponentAboveLimit
     */
    public static function provideRoundWithNegativeExponentAboveLimitData(): iterable
    {
        yield 'Half to even' => [
            'value' => '1e-1001',
            'precision' => 2,
            'mode' => \PHP_ROUND_HALF_EVEN,
            'expected' => '0.00',
        ];
        yield 'Half up with exact half digit' => [
            'value' => '5e-1001',
            'precision' => 2,
            'mode' => \PHP_ROUND_HALF_UP,
            'expected' => '0.00',
        ];
        yield 'Ceiling' => [
            'value' => '1e-1001',
            'precision' => 2,
            'mode' => 5,
            'expected' => '0.01',
        ];
        yield 'Ceiling of negative value' => [
            'value' => '-1e-1001',
            'precision' => 2,
            'mode' => 5,
            'expected' => '0.00',
        ];
        yield 'Floor of negative value' => [
            'value' => '-1e-1001',
            'precision' => 2,
            'mode' => 6,
            'expected' => '-0.01',
        ];
        yield 'Away from zero with negative precision' => [
            'value' => '1e-1001',
            'precision' => -2,
            'mode' => 8,
            'expected' => '100',
        ];
        yield 'Ceiling with integer digits in mantissa' => [
            'value' => '1234.5e-1004',
            'precision' => 0,
            'mode' => 5,
            'expected' => '1',
        ];
        yield 'Ceiling of zero' => [
            'value' => '0.0e-2000',
            'precision' => 2,
            'mode' => 5,
            'expected' => '0.00',
        ];
    }

    /**
     * @see testRoundSucceedsWithSeparators
     */
    public static function provideRoundWithSeparatorsData(): iterable
    {
        yield 'Thousands separator' => [
            'value' => '1234567.891',
            'precision' => 2,
            'decimalSeparator' => '.',
            'thousandsSeparator' => ',',
            'expected' => '1,234,567.89',
        ];
        yield 'Swapped separators' => [
            'value' => '1234567.891',
            'precision' => 2,
            'decimalSeparator' => ',',
            'thousandsSeparator' => '.',
            'expected' => '1.234.567,89',
        ];
        yield 'Negative with thousands separator' => [
            'value' => '-1234567',
            'precision' => 0,
            'decimalSeparator' => '.',
            'thousandsSeparator' => ',',
            'expected' => '-1,234,567',
        ];
        yield 'Integer part shorter than a group' => [
            'value' => '-12.5',
            'precision' => 1,
            'decimalSeparator' => '.',
            'thousandsSeparator' => ',',
            'expected' => '-12.5',
        ];
        yield 'Integer part of whole groups' => [
            'value' => '123456',
            'precision' => 0,
            'decimalSeparator' => '.',
            'thousandsSeparator' => ',',
            'expected' => '123,456',
        ];
        yield 'Multi-character separators' => [
            'value' => '1234.5',
            'precision' => 2,
            'decimalSeparator' => ' dec ',
            'thousandsSeparator' => ' th ',
            'expected' => '1 th 234 dec 50',
        ];
        yield 'Value above float range' => [
            'value' => '1' . \str_repeat('0', 309),
            'precision' => 0,
            'decimalSeparator' => '.',
            'thousandsSeparator' => ',',
            'expected' => '1' . \str_repeat(',000', 103),
        ];
    }

    public function testAbsSucceedsWithValueBelowScale(): void
    {
        $math = new MathHelper(scale: 2);

        $result = $math->abs('-1e-3', 3);

        self::assertSame('0.001', $result);
    }

    /**
     * @param numeric-string $value
     */
    #[DataProvider('provideInvalidAbsValueData')]
    public function testAbsThrowsExceptionWithInvalidValue(string $value): void
    {
        $math = new MathHelper();

        $this->expectException(ValueError::class);

        $math->abs($value);
    }

    public function testDivideThrowsExceptionWithZeroInExponentNotation(): void
    {
        $math = new MathHelper();

        $this->expectException(InvalidDivisionByZeroException::class);

        $math->divide('1', '0e5');
    }

    /**
     * @param numeric-string $value
     */
    #[DataProvider('provideRoundWithNegativeExponentAboveLimitData')]
    public function testRoundSucceedsWithNegativeExponentAboveLimit(
        string $value,
        int $precision,
        int $mode,
        string $expected,
    ): void {
        $math = new MathHelper();

        $actual = $math->round($value, $precision, $mode);

        self::assertSame($expected, $actual);
    }

    /**
     * @param numeric-string $value
     */
    #[DataProvider('provideRoundWithSeparatorsData')]
    public function testRoundSucceedsWithSeparators(
        string $value,
        int $precision,
        string $decimalSeparator,
        string $thousandsSeparator,
        string $expected,
    ): void {
        $math = new MathHelper(decimalSeparator: $decimalSeparator, thousandsSeparator: $thousandsSeparator);

        $actual = $math->round($value, $precision);

        self::assertSame($expected, $actual);
    }

    #[DataProvider('provideInvalidRoundValueData')]
    public function testRoundThrowsExceptionWithInvalidValue(string $value, ?int $precision): void
    {
        $math = new MathHelper();

        $this->expectException(ValueError::class);

        /** @phpstan-ignore argument.type */
        $math->round($value, $precision);
    }

    protected function getMath(): MathHelperInterface
    {
        return new MathHelper();
    }
}
