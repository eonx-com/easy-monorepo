<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit;

use EonX\EasyUtils\Math\Helper\MathHelperInterface;
use PHPUnit\Framework\Attributes\DataProvider;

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

    #[DataProvider('provideRoundData')]
    public function testRoundSucceeds(string $value, string $expected): void
    {
        $math = $this->getMath();
        $actual = $math->round($value);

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
