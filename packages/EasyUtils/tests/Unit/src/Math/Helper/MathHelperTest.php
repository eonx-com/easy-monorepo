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
     * @see testMathOperationSucceedsWithFractionBeyondConfiguredScale
     */
    public static function provideFractionBeyondConfiguredScaleData(): iterable
    {
        yield 'Add' => [
            'function' => 'add',
            'leftOperand' => '1',
            'rightOperand' => '0.125',
            'expected' => '1.125',
        ];
        yield 'Subtract' => [
            'function' => 'sub',
            'leftOperand' => '1',
            'rightOperand' => '0.125',
            'expected' => '0.875',
        ];
        yield 'Multiply' => [
            'function' => 'multiply',
            'leftOperand' => '0.25',
            'rightOperand' => '0.5',
            'expected' => '0.125',
        ];
        yield 'Divide' => [
            'function' => 'divide',
            'leftOperand' => '1',
            'rightOperand' => '8',
            'expected' => '0.125',
        ];
    }

    /**
     * @see testMathOperationSucceedsWithFractionBeyondDefaultScale
     */
    public static function provideFractionBeyondDefaultScaleData(): iterable
    {
        yield 'Add above the half, half to even' => [
            'function' => 'add',
            'leftOperand' => '2.5',
            'rightOperand' => '1e-100',
            'precision' => 0,
            'mode' => \PHP_ROUND_HALF_EVEN,
            'expected' => '3',
        ];
        yield 'Add to the left operand above the half, half to even' => [
            'function' => 'add',
            'leftOperand' => '2.5' . \str_repeat('0', 99) . '1',
            'rightOperand' => '0',
            'precision' => 0,
            'mode' => \PHP_ROUND_HALF_EVEN,
            'expected' => '3',
        ];
        yield 'Add above a whole number, ceiling' => [
            'function' => 'add',
            'leftOperand' => '1',
            'rightOperand' => '1e-100',
            'precision' => 0,
            'mode' => 5,
            'expected' => '2',
        ];
        yield 'Add below a negative whole number, floor' => [
            'function' => 'add',
            'leftOperand' => '-1',
            'rightOperand' => '-1e-100',
            'precision' => 0,
            'mode' => 6,
            'expected' => '-2',
        ];
        yield 'Subtract to above the half, half down' => [
            'function' => 'sub',
            'leftOperand' => '2.5',
            'rightOperand' => '-1e-100',
            'precision' => 0,
            'mode' => \PHP_ROUND_HALF_DOWN,
            'expected' => '3',
        ];
        yield 'Subtract from the left operand above the half, half to even' => [
            'function' => 'sub',
            'leftOperand' => '2.5' . \str_repeat('0', 99) . '1',
            'rightOperand' => '0',
            'precision' => 0,
            'mode' => \PHP_ROUND_HALF_EVEN,
            'expected' => '3',
        ];
        yield 'Multiply to above the half, half to even' => [
            'function' => 'multiply',
            'leftOperand' => '2.5',
            'rightOperand' => '1.' . \str_repeat('0', 99) . '1',
            'precision' => 0,
            'mode' => \PHP_ROUND_HALF_EVEN,
            'expected' => '3',
        ];
        yield 'Multiply to a value below the scale, ceiling' => [
            'function' => 'multiply',
            'leftOperand' => '1e-50',
            'rightOperand' => '1e-51',
            'precision' => 2,
            'mode' => 5,
            'expected' => '0.01',
        ];
        yield 'Divide to above the half, half to even' => [
            'function' => 'divide',
            'leftOperand' => '2.5' . \str_repeat('0', 99) . '1',
            'rightOperand' => '1',
            'precision' => 0,
            'mode' => \PHP_ROUND_HALF_EVEN,
            'expected' => '3',
        ];
        yield 'Divide to above the half, half down' => [
            'function' => 'divide',
            'leftOperand' => '5.' . \str_repeat('0', 99) . '1',
            'rightOperand' => '2',
            'precision' => 0,
            'mode' => \PHP_ROUND_HALF_DOWN,
            'expected' => '3',
        ];
        yield 'Divide to below the negative half, half down' => [
            'function' => 'divide',
            'leftOperand' => '5.' . \str_repeat('0', 99) . '1',
            'rightOperand' => '-2',
            'precision' => 0,
            'mode' => \PHP_ROUND_HALF_DOWN,
            'expected' => '-3',
        ];
        yield 'Divide negative operands to above the half, half down' => [
            'function' => 'divide',
            'leftOperand' => '-5.' . \str_repeat('0', 99) . '1',
            'rightOperand' => '-2',
            'precision' => 0,
            'mode' => \PHP_ROUND_HALF_DOWN,
            'expected' => '3',
        ];
        yield 'Divide to above a whole number, ceiling' => [
            'function' => 'divide',
            'leftOperand' => '1.' . \str_repeat('0', 99) . '1',
            'rightOperand' => '1',
            'precision' => 0,
            'mode' => 5,
            'expected' => '2',
        ];
        yield 'Divide to a negative value below the scale, away from zero' => [
            'function' => 'divide',
            'leftOperand' => '-1e-101',
            'rightOperand' => '1',
            'precision' => 2,
            'mode' => 8,
            'expected' => '-0.01',
        ];
        yield 'Divide to a non-terminating quotient, ceiling' => [
            'function' => 'divide',
            'leftOperand' => '1',
            'rightOperand' => '3',
            'precision' => 2,
            'mode' => 5,
            'expected' => '0.34',
        ];
        yield 'Divide to an exact quotient, ceiling' => [
            'function' => 'divide',
            'leftOperand' => '1',
            'rightOperand' => '4',
            'precision' => 2,
            'mode' => 5,
            'expected' => '0.25',
        ];
        yield 'Divide to an exact half, half to even' => [
            'function' => 'divide',
            'leftOperand' => '5',
            'rightOperand' => '2',
            'precision' => 0,
            'mode' => \PHP_ROUND_HALF_EVEN,
            'expected' => '2',
        ];
    }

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

    public function testCompSucceedsWithFractionBeyondConfiguredScale(): void
    {
        $math = new MathHelper(scale: 2);

        $result = $math->comp('0.001', '0.002');

        self::assertSame(-1, $result);
    }

    public function testCompSucceedsWithFractionBeyondDefaultScale(): void
    {
        $math = new MathHelper();

        $lessResult = $math->comp('1', '1.' . \str_repeat('0', 99) . '1');
        $greaterResult = $math->comp('1.' . \str_repeat('0', 99) . '1', '1');

        self::assertSame(-1, $lessResult);
        self::assertSame(1, $greaterResult);
    }

    public function testCompareThatSucceedsWithFractionBeyondConfiguredScale(): void
    {
        $math = new MathHelper(scale: 2);

        $result = $math->compareThat('0.001')
            ->lessThan('0.002');

        self::assertTrue($result);
    }

    public function testCompareThatSucceedsWithFractionBeyondDefaultScale(): void
    {
        $math = new MathHelper();

        $lessResult = $math->compareThat('1')
            ->lessThan('1.' . \str_repeat('0', 99) . '1');
        $greaterResult = $math->compareThat('1.' . \str_repeat('0', 99) . '1')
            ->greaterThan('1');

        self::assertTrue($lessResult);
        self::assertTrue($greaterResult);
    }

    public function testDivideThrowsExceptionWithZeroInExponentNotation(): void
    {
        $math = new MathHelper();

        $this->expectException(InvalidDivisionByZeroException::class);

        $math->divide('1', '0e5');
    }

    /**
     * @param numeric-string $leftOperand
     * @param numeric-string $rightOperand
     */
    #[DataProvider('provideFractionBeyondConfiguredScaleData')]
    public function testMathOperationSucceedsWithFractionBeyondConfiguredScale(
        string $function,
        string $leftOperand,
        string $rightOperand,
        string $expected,
    ): void {
        $math = new MathHelper(scale: 2);

        $actual = $math->{$function}($leftOperand, $rightOperand, 3);

        self::assertSame($expected, $actual);
    }

    /**
     * @param numeric-string $leftOperand
     * @param numeric-string $rightOperand
     */
    #[DataProvider('provideFractionBeyondDefaultScaleData')]
    public function testMathOperationSucceedsWithFractionBeyondDefaultScale(
        string $function,
        string $leftOperand,
        string $rightOperand,
        int $precision,
        int $mode,
        string $expected,
    ): void {
        $math = new MathHelper();

        $actual = $math->{$function}($leftOperand, $rightOperand, $precision, $mode);

        self::assertSame($expected, $actual);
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
