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
        ];
        yield 'Whitespace inside the number' => [
            'value' => '1 2',
        ];
    }

    /**
     * @see testRoundWithSeparatorsSucceeds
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

    #[DataProvider('provideInvalidRoundValueData')]
    public function testRoundThrowsExceptionWithInvalidValue(string $value): void
    {
        $math = new MathHelper();

        $this->expectException(ValueError::class);

        /** @phpstan-ignore argument.type */
        $math->round($value);
    }

    /**
     * @param numeric-string $value
     */
    #[DataProvider('provideRoundWithSeparatorsData')]
    public function testRoundWithSeparatorsSucceeds(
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

    protected function getMath(): MathHelperInterface
    {
        return new MathHelper();
    }
}
