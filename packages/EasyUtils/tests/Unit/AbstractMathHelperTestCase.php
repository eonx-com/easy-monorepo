<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit;

use EonX\EasyUtils\Math\Helper\MathHelperInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use ValueError;

abstract class AbstractMathHelperTestCase extends AbstractUnitTestCase
{
    /**
     * @see testAbsSucceeds
     */
    public static function provideAbsData(): iterable
    {
        yield [
            'value' => '-10.4',
            'precision' => 1,
            'result' => '10.4',
        ];
        yield [
            'value' => '-10',
            'precision' => null,
            'result' => '10',
        ];
        yield [
            'value' => '0.0',
            'precision' => 1,
            'result' => '0.0',
        ];
        yield [
            'value' => '10',
            'precision' => null,
            'result' => '10',
        ];
        yield [
            'value' => '10.4',
            'precision' => 1,
            'result' => '10.4',
        ];
        yield 'Negative value in exponent notation' => [
            'value' => '-2.5E-3',
            'precision' => 4,
            'result' => '0.0025',
        ];
        yield 'Positive value in exponent notation' => [
            'value' => '5.0E-5',
            'precision' => 5,
            'result' => '0.00005',
        ];
        yield 'Negative value above float precision' => [
            'value' => '-10000000000000001',
            'precision' => null,
            'result' => '10000000000000001',
        ];
    }

    /**
     * @see testAddSucceeds
     */
    public static function provideAddData(): iterable
    {
        yield 'Big numbers' => [
            'augend' => '10000000000000000000',
            'addend' => '10000000000000000000',
            'precision' => null,
            'expected' => '20000000000000000000',
        ];
        yield 'Addend in exponent notation with negative exponent' => [
            'augend' => '1',
            'addend' => '1.0E-6',
            'precision' => 6,
            'expected' => '1.000001',
        ];
        yield 'Augend in exponent notation with positive exponent' => [
            'augend' => '1.0E+15',
            'addend' => '1',
            'precision' => null,
            'expected' => '1000000000000001',
        ];
        yield 'Both operands in exponent notation' => [
            'augend' => '1.5e3',
            'addend' => '-2.5E-3',
            'precision' => 4,
            'expected' => '1499.9975',
        ];
        yield 'Value above float precision' => [
            'augend' => '10000000000000000',
            'addend' => '1',
            'precision' => null,
            'expected' => '10000000000000001',
        ];
        yield 'Value above float range' => [
            'augend' => '1' . \str_repeat('0', 309),
            'addend' => '1',
            'precision' => null,
            'expected' => '1' . \str_repeat('0', 308) . '1',
        ];
        yield 'Negative result' => [
            'augend' => '-10000000000000000',
            'addend' => '-1',
            'precision' => null,
            'expected' => '-10000000000000001',
        ];
    }

    /**
     * @see testCompSucceeds
     */
    public static function provideCompData(): iterable
    {
        yield 'Plain decimal operands' => [
            'leftOperand' => '1',
            'rightOperand' => '2',
            'expected' => -1,
        ];
        yield 'Left operand in exponent notation' => [
            'leftOperand' => '5.0E-5',
            'rightOperand' => '0.00005',
            'expected' => 0,
        ];
        yield 'Right operand in exponent notation' => [
            'leftOperand' => '1000000000000001',
            'rightOperand' => '1.0E+15',
            'expected' => 1,
        ];
        yield 'Negative operand in exponent notation' => [
            'leftOperand' => '-2.5E-3',
            'rightOperand' => '-0.0024',
            'expected' => -1,
        ];
    }

    /**
     * @see testCompareThatSucceeds
     */
    public static function provideCompareThatData(): iterable
    {
        yield [
            'leftOperand' => '10000000',
            'rightOperand' => '10000001',
            'compareMethod' => 'greaterOrEqualTo',
            'result' => false,
        ];
        yield [
            'leftOperand' => '10000000',
            'rightOperand' => '10000000',
            'compareMethod' => 'greaterOrEqualTo',
            'result' => true,
        ];
        yield [
            'leftOperand' => '10000001',
            'rightOperand' => '10000000',
            'compareMethod' => 'greaterOrEqualTo',
            'result' => true,
        ];
        yield [
            'leftOperand' => '10000000',
            'rightOperand' => '10000000',
            'compareMethod' => 'equalTo',
            'result' => true,
        ];
        yield [
            'leftOperand' => '10000000',
            'rightOperand' => '10000001',
            'compareMethod' => 'equalTo',
            'result' => false,
        ];
        yield [
            'leftOperand' => '10000001',
            'rightOperand' => '10000000',
            'compareMethod' => 'equalTo',
            'result' => false,
        ];
        yield [
            'leftOperand' => '10000001',
            'rightOperand' => '10000000',
            'compareMethod' => 'greaterThan',
            'result' => true,
        ];
        yield [
            'leftOperand' => '10000000',
            'rightOperand' => '10000000',
            'compareMethod' => 'greaterThan',
            'result' => false,
        ];
        yield [
            'leftOperand' => '10000000',
            'rightOperand' => '10000001',
            'compareMethod' => 'greaterThan',
            'result' => false,
        ];
        yield [
            'leftOperand' => '10000000',
            'rightOperand' => '10000001',
            'compareMethod' => 'lessOrEqualTo',
            'result' => true,
        ];
        yield [
            'leftOperand' => '10000000',
            'rightOperand' => '10000000',
            'compareMethod' => 'lessOrEqualTo',
            'result' => true,
        ];
        yield [
            'leftOperand' => '10000001',
            'rightOperand' => '10000000',
            'compareMethod' => 'lessOrEqualTo',
            'result' => false,
        ];
        yield [
            'leftOperand' => '10000001',
            'rightOperand' => '10000000',
            'compareMethod' => 'lessThan',
            'result' => false,
        ];
        yield [
            'leftOperand' => '10000000',
            'rightOperand' => '10000000',
            'compareMethod' => 'lessThan',
            'result' => false,
        ];
        yield [
            'leftOperand' => '10000000',
            'rightOperand' => '10000001',
            'compareMethod' => 'lessThan',
            'result' => true,
        ];
        yield [
            'leftOperand' => '91',
            'rightOperand' => '091',
            'compareMethod' => 'equalTo',
            'result' => true,
        ];
        yield 'Left operand in exponent notation' => [
            'leftOperand' => '5.0E-5',
            'rightOperand' => '0.00005',
            'compareMethod' => 'equalTo',
            'result' => true,
        ];
        yield 'Right operand in exponent notation' => [
            'leftOperand' => '0.000001',
            'rightOperand' => '1.0E-6',
            'compareMethod' => 'equalTo',
            'result' => true,
        ];
        yield 'Negative operand in exponent notation' => [
            'leftOperand' => '-2.5E-3',
            'rightOperand' => '0',
            'compareMethod' => 'lessThan',
            'result' => true,
        ];
        yield 'Big operand in exponent notation' => [
            'leftOperand' => '1.0E+15',
            'rightOperand' => '999999999999999',
            'compareMethod' => 'greaterThan',
            'result' => true,
        ];
        yield 'Both operands in exponent notation' => [
            'leftOperand' => '1.5e3',
            'rightOperand' => '1.5E+3',
            'compareMethod' => 'greaterOrEqualTo',
            'result' => true,
        ];
        yield 'Small operand in exponent notation' => [
            'leftOperand' => '1.0E-6',
            'rightOperand' => '0.000001',
            'compareMethod' => 'lessOrEqualTo',
            'result' => true,
        ];
    }

    /**
     * @see testDivideSucceeds
     */
    public static function provideDivideData(): iterable
    {
        yield 'With null precision' => [
            'dividend' => '1000',
            'divisor' => '3',
            'precision' => null,
            'expected' => '333',
        ];
        yield 'With precision' => [
            'dividend' => '1000',
            'divisor' => '3',
            'precision' => 2,
            'expected' => '333.33',
        ];
        yield 'Divisor in exponent notation' => [
            'dividend' => '1000',
            'divisor' => '5.0E-5',
            'precision' => null,
            'expected' => '20000000',
        ];
        yield 'Dividend in exponent notation' => [
            'dividend' => '5.0E-5',
            'divisor' => '10',
            'precision' => 6,
            'expected' => '0.000005',
        ];
        yield 'Both operands in exponent notation' => [
            'dividend' => '1.5e3',
            'divisor' => '-2.5E-3',
            'precision' => null,
            'expected' => '-600000',
        ];
        yield 'Negative with precision' => [
            'dividend' => '-1000',
            'divisor' => '3',
            'precision' => 2,
            'expected' => '-333.33',
        ];
        yield 'Value above float precision' => [
            'dividend' => '10000000000000000',
            'divisor' => '3',
            'precision' => 2,
            'expected' => '3333333333333333.33',
        ];
    }

    /**
     * @see testMultiplySucceeds
     */
    public static function provideMultiplyData(): iterable
    {
        yield 'Big numbers' => [
            'multiplicand' => '10000000000000000000',
            'multiplier' => '5',
            'precision' => null,
            'expected' => '50000000000000000000',
        ];
        yield 'Multiplier in exponent notation' => [
            'multiplicand' => '100000',
            'multiplier' => '5.0E-5',
            'precision' => null,
            'expected' => '5',
        ];
        yield 'Multiplicand in exponent notation' => [
            'multiplicand' => '1.0E-6',
            'multiplier' => '1000',
            'precision' => 3,
            'expected' => '0.001',
        ];
        yield 'Both operands in exponent notation' => [
            'multiplicand' => '1.0E+15',
            'multiplier' => '1.5e3',
            'precision' => null,
            'expected' => '1500000000000000000',
        ];
    }

    /**
     * @see testRoundSucceeds
     */
    public static function provideRoundData(): iterable
    {
        yield [
            'value' => '10.4',
            'expected' => '10',
        ];
        yield [
            'value' => '10.5',
            'expected' => '10',
        ];
        yield [
            'value' => '10.6',
            'expected' => '11',
        ];
        yield [
            'value' => '11.5',
            'expected' => '12',
        ];
        yield [
            'value' => '12.5',
            'expected' => '12',
        ];
        yield [
            'value' => '13.5',
            'expected' => '14',
        ];
        yield 'Negative above half' => [
            'value' => '-10.6',
            'expected' => '-11',
        ];
        yield 'Negative rounded to zero has no sign' => [
            'value' => '-0.4',
            'expected' => '0',
        ];
        yield 'Value above float precision' => [
            'value' => '10000000000000001',
            'expected' => '10000000000000001',
        ];
        yield 'Value above float range' => [
            'value' => '1' . \str_repeat('0', 309),
            'expected' => '1' . \str_repeat('0', 309),
        ];
        yield 'Negative value above float range' => [
            'value' => '-1' . \str_repeat('0', 309) . '.5',
            'expected' => '-1' . \str_repeat('0', 309),
        ];
    }

    /**
     * @see testRoundWithPrecisionAndModeSucceeds
     */
    public static function provideRoundWithPrecisionAndModeData(): iterable
    {
        $cases = [
            '2.5' => ['HALF_UP' => '3', 'HALF_DOWN' => '2', 'HALF_EVEN' => '2', 'HALF_ODD' => '3'],
            '3.5' => ['HALF_UP' => '4', 'HALF_DOWN' => '3', 'HALF_EVEN' => '4', 'HALF_ODD' => '3'],
            '-2.5' => ['HALF_UP' => '-3', 'HALF_DOWN' => '-2', 'HALF_EVEN' => '-2', 'HALF_ODD' => '-3'],
            '-3.5' => ['HALF_UP' => '-4', 'HALF_DOWN' => '-3', 'HALF_EVEN' => '-4', 'HALF_ODD' => '-3'],
            '2.51' => ['HALF_UP' => '3', 'HALF_DOWN' => '3', 'HALF_EVEN' => '3', 'HALF_ODD' => '3'],
            '-2.49' => ['HALF_UP' => '-2', 'HALF_DOWN' => '-2', 'HALF_EVEN' => '-2', 'HALF_ODD' => '-2'],
            '10000000000000000.5' => [
                'HALF_UP' => '10000000000000001',
                'HALF_DOWN' => '10000000000000000',
                'HALF_EVEN' => '10000000000000000',
                'HALF_ODD' => '10000000000000001',
            ],
            '1.4' => ['CEILING' => '2', 'FLOOR' => '1', 'TOWARDS_ZERO' => '1', 'AWAY_FROM_ZERO' => '2'],
            '-1.4' => ['CEILING' => '-1', 'FLOOR' => '-2', 'TOWARDS_ZERO' => '-1', 'AWAY_FROM_ZERO' => '-2'],
        ];
        $modes = [
            'HALF_UP' => \PHP_ROUND_HALF_UP,
            'HALF_DOWN' => \PHP_ROUND_HALF_DOWN,
            'HALF_EVEN' => \PHP_ROUND_HALF_EVEN,
            'HALF_ODD' => \PHP_ROUND_HALF_ODD,
            'CEILING' => 5,
            'FLOOR' => 6,
            'TOWARDS_ZERO' => 7,
            'AWAY_FROM_ZERO' => 8,
        ];

        foreach ($cases as $value => $expectedByMode) {
            foreach ($expectedByMode as $modeName => $expected) {
                yield \sprintf('%s with %s', $value, $modeName) => [
                    'value' => (string) $value,
                    'precision' => 0,
                    'mode' => $modes[$modeName],
                    'expected' => $expected,
                ];
            }
        }

        yield 'Precision 2 with HALF_UP' => [
            'value' => '1.005',
            'precision' => 2,
            'mode' => \PHP_ROUND_HALF_UP,
            'expected' => '1.01',
        ];
        yield 'Precision 2 with HALF_DOWN' => [
            'value' => '-1.005',
            'precision' => 2,
            'mode' => \PHP_ROUND_HALF_DOWN,
            'expected' => '-1.00',
        ];
        yield 'Precision pads zeros' => [
            'value' => '12.3',
            'precision' => 3,
            'mode' => null,
            'expected' => '12.300',
        ];
        yield 'Negative rounded to zero with precision has no sign' => [
            'value' => '-0.001',
            'precision' => 2,
            'mode' => null,
            'expected' => '0.00',
        ];
        yield 'Negative precision' => [
            'value' => '-1250',
            'precision' => -2,
            'mode' => \PHP_ROUND_HALF_EVEN,
            'expected' => '-1200',
        ];
        yield 'Fraction above float precision' => [
            'value' => '0.12345678901234567890125',
            'precision' => 22,
            'mode' => \PHP_ROUND_HALF_EVEN,
            'expected' => '0.1234567890123456789012',
        ];
        yield 'Value in exponent notation' => [
            'value' => '1.0E-5',
            'precision' => 5,
            'mode' => null,
            'expected' => '0.00001',
        ];
        yield 'Negative value in exponent notation' => [
            'value' => '-2.5E-3',
            'precision' => 3,
            'mode' => \PHP_ROUND_HALF_EVEN,
            'expected' => '-0.002',
        ];
        yield 'Value with trailing whitespace' => [
            'value' => '12 ',
            'precision' => 2,
            'mode' => null,
            'expected' => '12.00',
        ];
        yield 'Value with every whitespace character around it' => [
            'value' => " \t\n12\r\v\f",
            'precision' => 0,
            'mode' => null,
            'expected' => '12',
        ];
        yield 'Value in exponent notation with sign and surrounding whitespace' => [
            'value' => ' +12e1 ',
            'precision' => 0,
            'mode' => null,
            'expected' => '120',
        ];
    }

    /**
     * @see testSubSucceeds
     */
    public static function provideSubData(): iterable
    {
        yield 'Big numbers' => [
            'minuend' => '20000000000000000000',
            'subtrahend' => '10000000000000000000',
            'precision' => null,
            'expected' => '10000000000000000000',
        ];
        yield 'Subtrahend in exponent notation' => [
            'minuend' => '1',
            'subtrahend' => '5.0E-5',
            'precision' => 5,
            'expected' => '0.99995',
        ];
        yield 'Minuend in exponent notation' => [
            'minuend' => '1.0E+15',
            'subtrahend' => '1',
            'precision' => null,
            'expected' => '999999999999999',
        ];
        yield 'Both operands in exponent notation' => [
            'minuend' => '1.5e3',
            'subtrahend' => '-2.5E-3',
            'precision' => 4,
            'expected' => '1500.0025',
        ];
    }

    /**
     * @param numeric-string $value
     */
    #[DataProvider('provideAbsData')]
    public function testAbsSucceeds(string $value, ?int $precision, string $result): void
    {
        $math = $this->getMath();
        $actual = $math->abs($value, $precision);

        self::assertSame($result, $actual);
    }

    /**
     * @param numeric-string $augend
     * @param numeric-string $addend
     */
    #[DataProvider('provideAddData')]
    public function testAddSucceeds(string $augend, string $addend, ?int $precision, string $expected): void
    {
        $math = $this->getMath();
        $actual = $math->add($augend, $addend, $precision);

        self::assertSame($expected, $actual);
    }

    /**
     * @param numeric-string $leftOperand
     * @param numeric-string $rightOperand
     */
    #[DataProvider('provideCompData')]
    public function testCompSucceeds(string $leftOperand, string $rightOperand, int $expected): void
    {
        $math = $this->getMath();
        $actual = $math->comp($leftOperand, $rightOperand);

        self::assertSame($expected, $actual);
    }

    /**
     * @param numeric-string $leftOperand
     * @param numeric-string $rightOperand
     */
    #[DataProvider('provideCompareThatData')]
    public function testCompareThatSucceeds(
        string $leftOperand,
        string $rightOperand,
        string $compareMethod,
        bool $result,
    ): void {
        $math = $this->getMath();

        $actual = $math
            ->compareThat($leftOperand)
            ->{$compareMethod}($rightOperand);

        self::assertSame($result, $actual);
    }

    /**
     * @param numeric-string $dividend
     * @param numeric-string $divisor
     */
    #[DataProvider('provideDivideData')]
    public function testDivideSucceeds(
        string $dividend,
        string $divisor,
        ?int $precision,
        string $expected,
    ): void {
        $math = $this->getMath();
        $actual = $math->divide($dividend, $divisor, $precision);

        self::assertSame($expected, $actual);
    }

    /**
     * @param numeric-string $multiplicand
     * @param numeric-string $multiplier
     */
    #[DataProvider('provideMultiplyData')]
    public function testMultiplySucceeds(
        string $multiplicand,
        string $multiplier,
        ?int $precision,
        string $expected,
    ): void {
        $math = $this->getMath();
        $actual = $math->multiply($multiplicand, $multiplier, $precision);

        self::assertSame($expected, $actual);
    }

    /**
     * @param numeric-string $value
     */
    #[DataProvider('provideRoundData')]
    public function testRoundSucceeds(string $value, string $expected): void
    {
        $math = $this->getMath();
        $actual = $math->round($value);

        self::assertSame($expected, $actual);
    }

    public function testRoundThrowsExceptionWithInvalidMode(): void
    {
        $math = $this->getMath();

        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('Round mode must be between 1 and 8, 999 given.');

        $math->round('10.5', 0, 999);
    }

    /**
     * @param numeric-string $value
     */
    #[DataProvider('provideRoundWithPrecisionAndModeData')]
    public function testRoundWithPrecisionAndModeSucceeds(
        string $value,
        int $precision,
        ?int $mode,
        string $expected,
    ): void {
        $math = $this->getMath();
        $actual = $math->round($value, $precision, $mode);

        self::assertSame($expected, $actual);
    }

    /**
     * @param numeric-string $minuend
     * @param numeric-string $subtrahend
     */
    #[DataProvider('provideSubData')]
    public function testSubSucceeds(string $minuend, string $subtrahend, ?int $precision, string $expected): void
    {
        $math = $this->getMath();
        $actual = $math->sub($minuend, $subtrahend, $precision);

        self::assertSame($expected, $actual);
    }

    abstract protected function getMath(): MathHelperInterface;
}
