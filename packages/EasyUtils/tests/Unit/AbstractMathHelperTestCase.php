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
            'result' => '10.4',
            'precision' => 1,
        ];
        yield [
            'value' => '-10',
            'result' => '10',
        ];
        yield [
            'value' => '0.0',
            'result' => '0.0',
            'precision' => 1,
        ];
        yield [
            'value' => '10',
            'result' => '10',
        ];
        yield [
            'value' => '10.4',
            'result' => '10.4',
            'precision' => 1,
        ];
        yield 'Negative value above float precision' => [
            'value' => '-10000000000000001',
            'result' => '10000000000000001',
        ];
    }

    /**
     * @see testAddSucceeds
     */
    public static function provideAddData(): iterable
    {
        yield 'Big integers' => [
            'augend' => '10000000000000000000',
            'addend' => '10000000000000000000',
            'expected' => '20000000000000000000',
        ];
        yield 'Value above float precision' => [
            'augend' => '10000000000000000',
            'addend' => '1',
            'expected' => '10000000000000001',
        ];
        yield 'Value above float range' => [
            'augend' => '1' . \str_repeat('0', 309),
            'addend' => '1',
            'expected' => '1' . \str_repeat('0', 308) . '1',
        ];
        yield 'Negative result' => [
            'augend' => '-10000000000000000',
            'addend' => '-1',
            'expected' => '-10000000000000001',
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
    }

    /**
     * @see testDivideSucceeds
     */
    public static function provideDivideData(): iterable
    {
        yield 'With null precision' => [
            'expected' => '333',
            'dividend' => '1000',
            'divisor' => '3',
            'precision' => null,
        ];
        yield 'With precision' => [
            'expected' => '333.33',
            'dividend' => '1000',
            'divisor' => '3',
            'precision' => 2,
        ];
        yield 'Negative with precision' => [
            'expected' => '-333.33',
            'dividend' => '-1000',
            'divisor' => '3',
            'precision' => 2,
        ];
        yield 'Value above float precision' => [
            'expected' => '3333333333333333.33',
            'dividend' => '10000000000000000',
            'divisor' => '3',
            'precision' => 2,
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
        yield 'Negative half to even down' => [
            'value' => '-10.5',
            'expected' => '-10',
        ];
        yield 'Negative half to even up' => [
            'value' => '-11.5',
            'expected' => '-12',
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
        ];
        $modes = [
            'HALF_UP' => \PHP_ROUND_HALF_UP,
            'HALF_DOWN' => \PHP_ROUND_HALF_DOWN,
            'HALF_EVEN' => \PHP_ROUND_HALF_EVEN,
            'HALF_ODD' => \PHP_ROUND_HALF_ODD,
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
    }

    /**
     * @param numeric-string $value
     */
    #[DataProvider('provideAbsData')]
    public function testAbsSucceeds(string $value, string $result, ?int $precision = null): void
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
    public function testAddSucceeds(string $augend, string $addend, string $expected): void
    {
        $math = $this->getMath();
        $actual = $math->add($augend, $addend);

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
        string $expected,
        string $dividend,
        string $divisor,
        ?int $precision = null,
    ): void {
        $math = $this->getMath();
        $actual = $math->divide($dividend, $divisor, $precision);

        self::assertSame($expected, $actual);
    }

    public function testMultiplySucceeds(): void
    {
        $math = $this->getMath();
        $actual = $math->multiply('10000000000000000000', '5');

        self::assertSame('50000000000000000000', $actual);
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

    public function testRoundThrowsExceptionOnInvalidMode(): void
    {
        $math = $this->getMath();

        $this->expectException(ValueError::class);
        $this->expectExceptionMessage(
            'Round mode must be one of PHP_ROUND_HALF_UP, PHP_ROUND_HALF_DOWN, PHP_ROUND_HALF_EVEN or'
            . ' PHP_ROUND_HALF_ODD, 999 given.'
        );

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

    public function testSubSucceeds(): void
    {
        $math = $this->getMath();
        $actual = $math->sub('20000000000000000000', '10000000000000000000');

        self::assertSame('10000000000000000000', $actual);
    }

    abstract protected function getMath(): MathHelperInterface;
}
