<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Math\Helper;

use EonX\EasyUtils\Math\Helper\NumericStringHelper;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class NumericStringHelperTest extends AbstractUnitTestCase
{
    /**
     * @see testNormalizeSucceeds
     */
    public static function provideNormalizeData(): iterable
    {
        yield 'Plain integer is not changed' => [
            'value' => '-12',
            'expected' => '-12',
        ];
        yield 'Plain decimal is not changed' => [
            'value' => '1.2300',
            'expected' => '1.2300',
        ];
        yield 'Negative exponent' => [
            'value' => '5.0E-5',
            'expected' => '0.00005',
        ];
        yield 'Trailing zeros in the mantissa are dropped' => [
            'value' => '1.500e1',
            'expected' => '15',
        ];
        yield 'Negative value with negative exponent' => [
            'value' => '-2.5E-3',
            'expected' => '-0.0025',
        ];
        yield 'Positive exponent with plus sign' => [
            'value' => '1.0E+15',
            'expected' => '1000000000000000',
        ];
        yield 'Lowercase exponent' => [
            'value' => '1.5e3',
            'expected' => '1500',
        ];
        yield 'Decimal point moves inside the digits' => [
            'value' => '12.3456e2',
            'expected' => '1234.56',
        ];
        yield 'Zero exponent' => [
            'value' => '1e0',
            'expected' => '1',
        ];
        yield 'Plus sign' => [
            'value' => '+1e2',
            'expected' => '100',
        ];
        yield 'Mantissa without integer digits' => [
            'value' => '.5e1',
            'expected' => '5',
        ];
        yield 'Mantissa without fraction digits' => [
            'value' => '5.e-1',
            'expected' => '0.5',
        ];
        yield 'Negative zero' => [
            'value' => '-0.0e5',
            'expected' => '0',
        ];
        yield 'Exponent at the limit' => [
            'value' => '1e-1000',
            'expected' => '0.' . \str_repeat('0', 999) . '1',
        ];
        yield 'Positive exponent above the limit is not changed' => [
            'value' => '1e1001',
            'expected' => '1e1001',
        ];
        yield 'Negative exponent above the limit is not changed' => [
            'value' => '1.5E-999999999',
            'expected' => '1.5E-999999999',
        ];
        yield 'Exponent above the integer range is not changed' => [
            'value' => '1e99999999999999999999',
            'expected' => '1e99999999999999999999',
        ];
        yield 'Value with spaces is trimmed' => [
            'value' => ' 1e1 ',
            'expected' => '10',
        ];
        yield 'Value with trailing new line is trimmed' => [
            'value' => "1e5\n",
            'expected' => '100000',
        ];
        yield 'Value without exponent with whitespace is trimmed' => [
            'value' => " \t1.5\v\f",
            'expected' => '1.5',
        ];
        yield 'Whitespace only is not changed' => [
            'value' => '  ',
            'expected' => '  ',
        ];
        yield 'Sign with whitespace is not changed' => [
            'value' => ' -',
            'expected' => ' -',
        ];
        yield 'Zero with positive exponent above the limit' => [
            'value' => '-0.0e1001',
            'expected' => '0',
        ];
        yield 'Exponent padded with zeros beyond nine digits' => [
            'value' => '1e-00000000001',
            'expected' => '0.1',
        ];
        yield 'Exponent with more digits than an integer holds is not changed' => [
            'value' => '1e-' . \str_repeat('9', 309),
            'expected' => '1e-' . \str_repeat('9', 309),
        ];
        yield 'Zero with exponent of more digits than an integer holds' => [
            'value' => '0e' . \str_repeat('9', 309),
            'expected' => '0',
        ];
        yield 'Zero with negative exponent above the limit' => [
            'value' => '0e-1001',
            'expected' => '0',
        ];
        yield 'Mantissa without digits is not changed' => [
            'value' => 'e5',
            'expected' => 'e5',
        ];
        yield 'Exponent without digits is not changed' => [
            'value' => '1e',
            'expected' => '1e',
        ];
    }

    #[DataProvider('provideNormalizeData')]
    public function testNormalizeSucceeds(string $value, string $expected): void
    {
        $actual = NumericStringHelper::normalize($value);

        self::assertSame($expected, $actual);
    }
}
