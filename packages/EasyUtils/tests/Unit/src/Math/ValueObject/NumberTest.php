<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Math\ValueObject;

use EonX\EasyUtils\Math\ValueObject\Number;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;
use UnexpectedValueException;
use ValueError;

final class NumberTest extends TestCase
{
    /**
     * @see testAbsSucceedsWithWhitespace
     */
    public static function provideAbsWithWhitespaceData(): iterable
    {
        yield 'Negative value with spaces' => [
            'value' => ' -5 ',
            'expectedRawValue' => '5',
        ];

        yield 'Negative value in exponent notation with tab and new line' => [
            'value' => "\t-1e3\n",
            'expectedRawValue' => '1e3',
        ];

        yield 'Positive value with spaces' => [
            'value' => ' 5 ',
            'expectedRawValue' => '5',
        ];
    }

    /**
     * @see testMathOperationThrowsExceptionWithDegenerateOperand
     */
    public static function provideDegenerateOperandData(): iterable
    {
        yield 'Add spaces' => [
            'function' => 'add',
            'operand' => '  ',
        ];
        yield 'Subtract tab and new line' => [
            'function' => 'subtract',
            'operand' => "\t\n",
        ];
        yield 'Multiply by spaces' => [
            'function' => 'multiply',
            'operand' => '  ',
        ];
        yield 'Divide by spaces' => [
            'function' => 'divide',
            'operand' => '  ',
        ];
        yield 'Compare with spaces' => [
            'function' => 'compare',
            'operand' => '  ',
        ];
        yield 'Multiply by sign with spaces' => [
            'function' => 'multiply',
            'operand' => ' -',
        ];
        yield 'Add plus sign with spaces' => [
            'function' => 'add',
            'operand' => ' + ',
        ];
        yield 'Divide by sign with spaces' => [
            'function' => 'divide',
            'operand' => '- ',
        ];
        yield 'Compare with decimal point and whitespace' => [
            'function' => 'compare',
            'operand' => "\t.\n",
        ];
        yield 'Subtract null byte with space' => [
            'function' => 'subtract',
            'operand' => " \0",
        ];
    }

    /**
     * @see testMathOperationSucceedsWithExponentNotation
     */
    public static function provideExponentNotationData(): iterable
    {
        yield 'Add to value in exponent notation' => [
            'function' => 'add',
            'value' => '1.5e3',
            'operand' => '1',
            'precision' => 0,
            'expectedResult' => '1501',
        ];
        yield 'Subtract from value in exponent notation' => [
            'function' => 'subtract',
            'value' => '1.5e3',
            'operand' => '1',
            'precision' => 0,
            'expectedResult' => '1499',
        ];
        yield 'Multiply value in exponent notation' => [
            'function' => 'multiply',
            'value' => '1.5e3',
            'operand' => '2',
            'precision' => 0,
            'expectedResult' => '3000',
        ];
        yield 'Divide value in exponent notation' => [
            'function' => 'divide',
            'value' => '1.5e3',
            'operand' => '3',
            'precision' => 0,
            'expectedResult' => '500',
        ];
        yield 'Compare value in exponent notation' => [
            'function' => 'compare',
            'value' => '1.5e3',
            'operand' => '1500',
            'precision' => 0,
            'expectedResult' => '0',
        ];
        yield 'Add Number operand in exponent notation' => [
            'function' => 'add',
            'value' => '1',
            'operand' => new Number('1.0E-6'),
            'precision' => 6,
            'expectedResult' => '1.000001',
        ];
        yield 'Compare with Number operand in exponent notation' => [
            'function' => 'compare',
            'value' => '1500',
            'operand' => new Number('1.5e3'),
            'precision' => 0,
            'expectedResult' => '0',
        ];
        yield 'Multiply by float that casts to exponent notation' => [
            'function' => 'multiply',
            'value' => '100000',
            'operand' => 0.005 / 100,
            'precision' => 0,
            'expectedResult' => '5',
        ];
        yield 'Multiply by string in exponent notation' => [
            'function' => 'multiply',
            'value' => '100000',
            'operand' => '5.0E-5',
            'precision' => 2,
            'expectedResult' => '5.00',
        ];
        yield 'Add string in exponent notation' => [
            'function' => 'add',
            'value' => '1',
            'operand' => '1.0E-6',
            'precision' => 6,
            'expectedResult' => '1.000001',
        ];
        yield 'Subtract string in exponent notation' => [
            'function' => 'subtract',
            'value' => '1',
            'operand' => '-2.5E-3',
            'precision' => 4,
            'expectedResult' => '1.0025',
        ];
        yield 'Divide by string in exponent notation' => [
            'function' => 'divide',
            'value' => '3000',
            'operand' => '1.5e3',
            'precision' => 0,
            'expectedResult' => '2',
        ];
        yield 'Compare with float that casts to exponent notation' => [
            'function' => 'compare',
            'value' => '1000000000000000',
            'operand' => 1.0E+15,
            'precision' => 0,
            'expectedResult' => '0',
        ];
        yield 'Multiply by Number with lower precision in exponent notation' => [
            'function' => 'multiply',
            'value' => '100000',
            'operand' => new Number('5.0E-5'),
            'precision' => 0,
            'expectedResult' => '5',
        ];
        yield 'Divide by Number with lower precision' => [
            'function' => 'divide',
            'value' => '10',
            'operand' => new Number('0.4'),
            'precision' => 0,
            'expectedResult' => '25',
        ];
        yield 'Subtract Number with lower precision' => [
            'function' => 'subtract',
            'value' => '1',
            'operand' => new Number('0.4'),
            'precision' => 1,
            'expectedResult' => '0.6',
        ];
    }

    /**
     * @see testMathOperationSucceeds
     */
    public static function provideFunctionData(): iterable
    {
        yield [
            'function' => 'abs',
            'input' => -100,
            'args' => [],
            'expectedResult' => 100,
        ];
        yield [
            'function' => 'abs',
            'input' => 200,
            'args' => [],
            'expectedResult' => 200,
        ];

        yield [
            'function' => 'add',
            'input' => 100,
            'args' => [20],
            'expectedResult' => 120,
        ];
        yield [
            'function' => 'add',
            'input' => -10,
            'args' => [20],
            'expectedResult' => 10,
        ];

        yield [
            'function' => 'subtract',
            'input' => 120,
            'args' => [20],
            'expectedResult' => 100,
        ];
        yield [
            'function' => 'subtract',
            'input' => -10,
            'args' => [20],
            'expectedResult' => -30,
        ];

        yield [
            'function' => 'compare',
            'input' => 10,
            'args' => [20],
            'expectedResult' => -1,
        ];
        yield [
            'function' => 'compare',
            'input' => 10,
            'args' => [10],
            'expectedResult' => 0,
        ];
        yield [
            'function' => 'compare',
            'input' => 10,
            'args' => [5],
            'expectedResult' => 1,
        ];

        yield [
            'function' => 'multiply',
            'input' => 10,
            'args' => [4],
            'expectedResult' => 40,
        ];
        yield [
            'function' => 'multiply',
            'input' => -10,
            'args' => [2],
            'expectedResult' => -20,
        ];
        yield [
            'function' => 'multiply',
            'input' => 1000,
            'args' => [1],
            'expectedResult' => 1000,
        ];

        yield [
            'function' => 'divide',
            'input' => 10,
            'args' => [2],
            'expectedResult' => 5,
        ];
        yield [
            'function' => 'divide',
            'input' => -10,
            'args' => [2],
            'expectedResult' => -5,
        ];

        yield [
            'function' => 'isEqualTo',
            'input' => 10,
            'args' => [10],
            'expectedResult' => true,
        ];
        yield [
            'function' => 'isEqualTo',
            'input' => 10,
            'args' => [3],
            'expectedResult' => false,
        ];

        yield [
            'function' => 'isGreaterThan',
            'input' => 10,
            'args' => [5],
            'expectedResult' => true,
        ];
        yield [
            'function' => 'isGreaterThan',
            'input' => 10,
            'args' => [10],
            'expectedResult' => false,
        ];
        yield [
            'function' => 'isGreaterThan',
            'input' => 10,
            'args' => [20],
            'expectedResult' => false,
        ];

        yield [
            'function' => 'isGreaterThanOrEqualTo',
            'input' => 10,
            'args' => [5],
            'expectedResult' => true,
        ];
        yield [
            'function' => 'isGreaterThanOrEqualTo',
            'input' => 10,
            'args' => [10],
            'expectedResult' => true,
        ];
        yield [
            'function' => 'isGreaterThanOrEqualTo',
            'input' => 10,
            'args' => [20],
            'expectedResult' => false,
        ];

        yield [
            'function' => 'isLessThan',
            'input' => 10,
            'args' => [5],
            'expectedResult' => false,
        ];
        yield [
            'function' => 'isLessThan',
            'input' => 10,
            'args' => [10],
            'expectedResult' => false,
        ];
        yield [
            'function' => 'isLessThan',
            'input' => 10,
            'args' => [20],
            'expectedResult' => true,
        ];

        yield [
            'function' => 'isLessThanOrEqualTo',
            'input' => 10,
            'args' => [5],
            'expectedResult' => false,
        ];
        yield [
            'function' => 'isLessThanOrEqualTo',
            'input' => 10,
            'args' => [10],
            'expectedResult' => true,
        ];
        yield [
            'function' => 'isLessThanOrEqualTo',
            'input' => 10,
            'args' => [20],
            'expectedResult' => true,
        ];

        yield [
            'function' => 'isZero',
            'input' => 0,
            'args' => [],
            'expectedResult' => true,
        ];

        yield [
            'function' => 'isNegative',
            'input' => -10,
            'args' => [],
            'expectedResult' => true,
        ];
        yield [
            'function' => 'isNegative',
            'input' => 0,
            'args' => [],
            'expectedResult' => false,
        ];
        yield [
            'function' => 'isNegative',
            'input' => 10,
            'args' => [],
            'expectedResult' => false,
        ];

        yield [
            'function' => 'isNegativeOrZero',
            'input' => -10,
            'args' => [],
            'expectedResult' => true,
        ];
        yield [
            'function' => 'isNegativeOrZero',
            'input' => 0,
            'args' => [],
            'expectedResult' => true,
        ];

        yield [
            'function' => 'isPositive',
            'input' => 10,
            'args' => [],
            'expectedResult' => true,
        ];
        yield [
            'function' => 'isPositive',
            'input' => 0,
            'args' => [],
            'expectedResult' => false,
        ];
        yield [
            'function' => 'isPositive',
            'input' => -1,
            'args' => [],
            'expectedResult' => false,
        ];

        yield [
            'function' => 'isPositiveOrZero',
            'input' => 10,
            'args' => [],
            'expectedResult' => true,
        ];
        yield [
            'function' => 'isPositiveOrZero',
            'input' => 0,
            'args' => [],
            'expectedResult' => true,
        ];
        yield [
            'function' => 'isPositiveOrZero',
            'input' => -1,
            'args' => [],
            'expectedResult' => false,
        ];
    }

    /**
     * @see testMathOperationSucceedsWithHalfAwayFromZeroRounding
     */
    public static function provideHalfAwayFromZeroRoundingData(): iterable
    {
        yield 'Divide with last digit 5 at scale' => [
            'function' => 'divide',
            'value' => '2',
            'operand' => '7',
            'precision' => 2,
            'expectedResult' => '0.29',
        ];
        yield 'Divide to exact half at precision 2' => [
            'function' => 'divide',
            'value' => '1',
            'operand' => '8',
            'precision' => 2,
            'expectedResult' => '0.13',
        ];
        yield 'Divide to exact half' => [
            'function' => 'divide',
            'value' => '5',
            'operand' => '2',
            'precision' => 0,
            'expectedResult' => '3',
        ];
        yield 'Divide negative value to exact half' => [
            'function' => 'divide',
            'value' => '-5',
            'operand' => '2',
            'precision' => 0,
            'expectedResult' => '-3',
        ];
        yield 'Multiply to exact half' => [
            'function' => 'multiply',
            'value' => '100',
            'operand' => '0.005',
            'precision' => 0,
            'expectedResult' => '1',
        ];
        yield 'Add to exact half' => [
            'function' => 'add',
            'value' => '2',
            'operand' => '0.5',
            'precision' => 0,
            'expectedResult' => '3',
        ];
        yield 'Subtract to exact half' => [
            'function' => 'subtract',
            'value' => '3',
            'operand' => '0.5',
            'precision' => 0,
            'expectedResult' => '3',
        ];
    }

    /**
     * @see testConstructorThrowsExceptionWithInvalidValue
     */
    public static function provideInvalidData(): iterable
    {
        yield [
            'value' => '3.2.1',
        ];
        yield [
            'value' => 'some-string',
        ];
        yield [
            'value' => '  ',
        ];
        yield [
            'value' => ' -',
        ];
        yield [
            'value' => '5s',
        ];
    }

    /**
     * @see testMaxSucceeds
     */
    public static function provideMaxData(): iterable
    {
        yield [
            'values' => [new Number('100'), new Number('10'), new Number(400)],
            'expectedValue' => 400,
        ];
        yield [
            'values' => [new Number('-10'), new Number(-30)],
            'expectedValue' => -10,
        ];
        yield [
            'values' => [new Number(30)],
            'expectedValue' => 30,
        ];
        yield [
            'values' => [],
            'expectedValue' => null,
        ];
    }

    /**
     * @see testMinSucceeds
     */
    public static function provideMinData(): iterable
    {
        yield [
            'values' => [new Number('100'), new Number(10), new Number('400')],
            'expectedValue' => 10,
        ];
        yield [
            'values' => [new Number(-10), new Number('-30')],
            'expectedValue' => -30,
        ];
        yield [
            'values' => [new Number(30)],
            'expectedValue' => 30,
        ];
        yield [
            'values' => [],
            'expectedValue' => null,
        ];
    }

    /**
     * @see testMathOperationSucceedsWithNegativePrecision
     */
    public static function provideNegativePrecisionData(): iterable
    {
        yield 'Round to tens' => [
            'function' => 'add',
            'value' => '15',
            'operand' => '0',
            'precision' => -1,
            'expectedResult' => '20',
        ];
        yield 'Round to hundreds' => [
            'function' => 'add',
            'value' => '40',
            'operand' => '10',
            'precision' => -2,
            'expectedResult' => '100',
        ];
        yield 'Round below half to zero' => [
            'function' => 'multiply',
            'value' => '12',
            'operand' => '1',
            'precision' => -2,
            'expectedResult' => '0',
        ];
    }

    /**
     * @see testToStringSucceedsAndDoesCorrectRounding
     */
    public static function provideRoundData(): iterable
    {
        yield [
            'value' => '3.2',
            'precision' => 0,
            'expectedResult' => '3',
        ];
        yield [
            'value' => '3.4',
            'precision' => 0,
            'expectedResult' => '3',
        ];
        yield [
            'value' => '3.5',
            'precision' => 0,
            'expectedResult' => '4',
        ];
        yield [
            'value' => '4.5',
            'precision' => 0,
            'expectedResult' => '4',
        ];
        yield [
            'value' => '4.51',
            'precision' => 0,
            'expectedResult' => '5',
        ];
        yield [
            'value' => '5.5',
            'precision' => 0,
            'expectedResult' => '6',
        ];
        yield [
            'value' => '-7.5',
            'precision' => 0,
            'expectedResult' => '-8',
        ];
        yield [
            'value' => '-8.3',
            'precision' => 0,
            'expectedResult' => '-8',
        ];
        yield [
            'value' => '-8.5',
            'precision' => 0,
            'expectedResult' => '-8',
        ];
        yield [
            'value' => '-8.7',
            'precision' => 0,
            'expectedResult' => '-9',
        ];
        yield [
            'value' => '10.1234',
            'precision' => 2,
            'expectedResult' => '10.12',
        ];
        yield [
            'value' => '10.1234',
            'precision' => 3,
            'expectedResult' => '10.123',
        ];
        yield [
            'value' => '10.1235',
            'precision' => 3,
            'expectedResult' => '10.124',
        ];
        yield [
            'value' => '10.1245',
            'precision' => 3,
            'expectedResult' => '10.124',
        ];
        yield [
            'value' => '10',
            'precision' => 3,
            'expectedResult' => '10.000',
        ];
        yield [
            'value' => '0.8',
            'precision' => 2,
            'expectedResult' => '0.80',
        ];
        yield [
            'value' => '0.25',
            'precision' => 2,
            'expectedResult' => '0.25',
        ];
        yield [
            'value' => '0.253',
            'precision' => 2,
            'expectedResult' => '0.25',
        ];
        yield [
            'value' => '0.255',
            'precision' => 2,
            'expectedResult' => '0.26',
        ];
        yield [
            'value' => '0.256',
            'precision' => 2,
            'expectedResult' => '0.26',
        ];
        yield [
            'value' => '0.5',
            'precision' => 2,
            'expectedResult' => '0.50',
        ];
        yield [
            'value' => '0.35',
            'precision' => 2,
            'expectedResult' => '0.35',
        ];
        yield [
            'value' => '0.35',
            'precision' => 5,
            'expectedResult' => '0.35000',
        ];
        yield 'Exponent notation with negative exponent' => [
            'value' => '5.0E-5',
            'precision' => 5,
            'expectedResult' => '0.00005',
        ];
        yield 'Negative value in exponent notation' => [
            'value' => '-2.5E-3',
            'precision' => 4,
            'expectedResult' => '-0.0025',
        ];
        yield 'Exponent notation with positive exponent' => [
            'value' => '1.0E+15',
            'precision' => 0,
            'expectedResult' => '1000000000000000',
        ];
        yield 'Exponent notation with lowercase exponent' => [
            'value' => '1.5e3',
            'precision' => 0,
            'expectedResult' => '1500',
        ];
        yield 'Half to even with exponent notation without fraction' => [
            'value' => '5e-1',
            'precision' => 0,
            'expectedResult' => '0',
        ];
        yield 'Half to even with exponent notation with fraction' => [
            'value' => '5.0e-1',
            'precision' => 0,
            'expectedResult' => '0',
        ];
        yield 'Half to even with trailing zero' => [
            'value' => '0.50',
            'precision' => 0,
            'expectedResult' => '0',
        ];
        yield 'Below half with last digit 5' => [
            'value' => '1.25',
            'precision' => 0,
            'expectedResult' => '1',
        ];
        yield 'Half to even at precision 1' => [
            'value' => '1.25',
            'precision' => 1,
            'expectedResult' => '1.2',
        ];
        yield 'Negative half to even' => [
            'value' => '-2.5',
            'precision' => 0,
            'expectedResult' => '-2',
        ];
    }

    /**
     * @see testToMoneyStringSucceeds
     */
    public static function provideToMoneyStringData(): iterable
    {
        yield [
            'value' => '100',
            'expectedResult' => '1',
            'trimTrailingZero' => true,
        ];
        yield [
            'value' => '100',
            'expectedResult' => '1.00',
            'trimTrailingZero' => false,
        ];
        yield [
            'value' => '123',
            'expectedResult' => '1.23',
            'trimTrailingZero' => false,
        ];
        yield [
            'value' => '123',
            'expectedResult' => '1.23',
            'trimTrailingZero' => true,
        ];
        yield 'Value above integer range' => [
            'value' => '1e21',
            'expectedResult' => '10000000000000000000',
            'trimTrailingZero' => true,
        ];
    }

    /**
     * @see testMathOperationSucceedsWithWhitespace
     */
    public static function provideWhitespaceData(): iterable
    {
        yield 'Add to value with whitespace' => [
            'function' => 'add',
            'value' => " \t1.25\n",
            'operand' => '1',
            'precision' => 2,
            'expectedResult' => '2.25',
        ];
        yield 'Add operand with whitespace' => [
            'function' => 'add',
            'value' => '1',
            'operand' => " \r0.5\v\f",
            'precision' => 1,
            'expectedResult' => '1.5',
        ];
    }

    #[DataProvider('provideAbsWithWhitespaceData')]
    public function testAbsSucceedsWithWhitespace(string $value, string $expectedRawValue): void
    {
        $number = new Number($value);

        $result = $number->abs();

        self::assertSame($expectedRawValue, $result->getRawValue());
    }

    public function testConstructorCopiesRoundedValueOfNumber(): void
    {
        $source = new Number('1.5e3', 3);

        $result = new Number($source);

        self::assertSame('1500.000', $result->getRawValue());
    }

    #[DataProvider('provideInvalidData')]
    public function testConstructorThrowsExceptionWithInvalidValue(string $value): void
    {
        $exception = null;

        try {
            new Number($value);
        } catch (Throwable $exception) {
        }

        self::assertInstanceOf(UnexpectedValueException::class, $exception);
    }

    public function testConstructorThrowsExceptionWithOriginalValueInMessage(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage("Value must be a number but ' -' is given.");

        new Number(' -');
    }

    public function testGetRawValueReturnsValueInExponentNotationUnchanged(): void
    {
        $number = new Number('1e3');

        $result = $number->getRawValue();

        self::assertSame('1e3', $result);
        self::assertSame('1000', (string) $number);
    }

    public function testGetRawValueReturnsValueWithWhitespaceUnchanged(): void
    {
        $number = new Number(" 5\t", 2);

        $result = $number->getRawValue();

        self::assertSame(" 5\t", $result);
        self::assertSame('5.00', (string) $number);
    }

    #[DataProvider('provideFunctionData')]
    public function testMathOperationSucceeds(string $function, int $input, array $args, int|bool $expectedResult): void
    {
        $constructorValueCastFunctions = [
            '\strval',
            '\intval',
        ];
        $object = new Number($constructorValueCastFunctions[\random_int(0, 1)]($input));
        $argumentCastFunctions = [
            '\strval',
            '\intval',
            '\floatval',
            static fn(int $a): Number => new Number($a),
        ];
        $args = \array_map($argumentCastFunctions[\random_int(0, 3)], $args);
        $objectValue = (string) $object;

        $result = $object->{$function}(...$args);

        self::assertSame((string) $expectedResult, (string) $result);
        self::assertSame($objectValue, (string) $object);
    }

    #[DataProvider('provideExponentNotationData')]
    public function testMathOperationSucceedsWithExponentNotation(
        string $function,
        string $value,
        string|float|Number $operand,
        int $precision,
        string $expectedResult,
    ): void {
        $number = new Number($value, $precision);

        $result = $number->{$function}($operand);

        self::assertSame($expectedResult, (string) $result);
    }

    #[DataProvider('provideHalfAwayFromZeroRoundingData')]
    public function testMathOperationSucceedsWithHalfAwayFromZeroRounding(
        string $function,
        string $value,
        string $operand,
        int $precision,
        string $expectedResult,
    ): void {
        $number = new Number($value, $precision);

        $result = $number->{$function}($operand);

        self::assertSame($expectedResult, (string) $result);
    }

    #[DataProvider('provideNegativePrecisionData')]
    public function testMathOperationSucceedsWithNegativePrecision(
        string $function,
        string $value,
        string $operand,
        int $precision,
        string $expectedResult,
    ): void {
        $number = new Number($value, $precision);

        $result = $number->{$function}($operand);

        self::assertSame($expectedResult, (string) $result);
    }

    #[DataProvider('provideWhitespaceData')]
    public function testMathOperationSucceedsWithWhitespace(
        string $function,
        string $value,
        string $operand,
        int $precision,
        string $expectedResult,
    ): void {
        $number = new Number($value, $precision);

        $result = $number->{$function}($operand);

        self::assertSame($expectedResult, (string) $result);
    }

    #[DataProvider('provideDegenerateOperandData')]
    public function testMathOperationThrowsExceptionWithDegenerateOperand(string $function, string $operand): void
    {
        $number = new Number(50);

        $this->expectException(ValueError::class);

        $number->{$function}($operand);
    }

    /**
     * @param \EonX\EasyUtils\Math\ValueObject\Number[] $values
     */
    #[DataProvider('provideMaxData')]
    public function testMaxSucceeds(array $values, ?int $expectedValue = null): void
    {
        $result = Number::max(...$values);

        self::assertSame((string) $expectedValue, (string) $result);
    }

    /**
     * @param \EonX\EasyUtils\Math\ValueObject\Number[] $values
     */
    #[DataProvider('provideMinData')]
    public function testMinSucceeds(array $values, ?int $expectedValue = null): void
    {
        $result = Number::min(...$values);

        self::assertSame((string) $expectedValue, (string) $result);
    }

    #[DataProvider('provideToMoneyStringData')]
    public function testToMoneyStringSucceeds(string $value, string $expectedResult, bool $trimTrailingZero): void
    {
        $number = new Number($value);

        $result = $number->toMoneyString($trimTrailingZero);

        self::assertSame($expectedResult, $result);
    }

    #[DataProvider('provideRoundData')]
    public function testToStringSucceedsAndDoesCorrectRounding(
        string $value,
        int $precision,
        string $expectedResult,
    ): void {
        $integer = new Number($value, $precision);

        self::assertSame($expectedResult, (string) $integer);
    }

    public function testToStringSucceedsWithBigNumbers(): void
    {
        $integer1 = new Number('9999999999999999999999');

        $result = $integer1->add(1);

        self::assertSame('10000000000000000000000', (string) $result);
    }

    public function testToStringSucceedsWithCanonicalValue(): void
    {
        $number = new Number('.5', 2);

        $result = (string) $number;

        self::assertSame('0.50', $result);
    }

    public function testToStringSucceedsWithMultipleOperations(): void
    {
        $integer1 = new Number(10);
        $integer2 = $integer1->divide(3);
        $integer3 = $integer2->multiply(3);

        self::assertSame('9', (string) $integer3);
    }

    public function testToStringSucceedsWithNegativePrecision(): void
    {
        $number = new Number('15', -1);

        $result = (string) $number;

        self::assertSame('20', $result);
    }

    public function testToStringSucceedsWithWhitespace(): void
    {
        $number = new Number(' 1.25', 2);

        $result = (string) $number;

        self::assertSame('1.25', $result);
    }
}
