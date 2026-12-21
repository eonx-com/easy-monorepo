<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Laravel\Math\Helper;

use Closure;
use EonX\EasyUtils\Math\Helper\MathHelperInterface;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyUtils\Tests\Unit\Laravel\LaravelTestCaseTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class ConfiguredMathHelperTest extends AbstractUnitTestCase
{
    use LaravelTestCaseTrait;

    /**
     * @see testItUsesMathConfig
     */
    public static function provideMathConfigData(): iterable
    {
        yield 'round_precision and format separators' => [
            'config' => [
                'format_decimal_separator' => ',',
                'format_thousands_separator' => ' ',
                'round_precision' => 2,
            ],
            'calculate' => static fn(MathHelperInterface $math): string => $math->round('1234.5'),
            'expected' => '1 234,50',
        ];
        yield 'round_precision as string' => [
            'config' => [
                'round_precision' => '2',
            ],
            'calculate' => static fn(MathHelperInterface $math): string => $math->round('1.234'),
            'expected' => '1.23',
        ];
        yield 'round_mode as int' => [
            'config' => [
                'round_mode' => \PHP_ROUND_HALF_UP,
            ],
            'calculate' => static fn(MathHelperInterface $math): string => $math->round('2.5'),
            'expected' => '3',
        ];
        yield 'round_mode as string' => [
            'config' => [
                'round_mode' => (string) \PHP_ROUND_HALF_UP,
            ],
            'calculate' => static fn(MathHelperInterface $math): string => $math->round('2.5'),
            'expected' => '3',
        ];
        yield 'round_mode as empty string' => [
            'config' => [
                'round_mode' => '',
            ],
            'calculate' => static fn(MathHelperInterface $math): string => $math->round('2.5'),
            'expected' => '2',
        ];
        yield 'scale as int' => [
            'config' => [
                'scale' => 2,
            ],
            'calculate' => static fn(MathHelperInterface $math): string => $math->divide('1', '3', 4),
            'expected' => '0.3300',
        ];
        yield 'scale as string' => [
            'config' => [
                'scale' => '2',
            ],
            'calculate' => static fn(MathHelperInterface $math): string => $math->divide('1', '3', 4),
            'expected' => '0.3300',
        ];
        yield 'scale as empty string' => [
            'config' => [
                'scale' => '',
            ],
            'calculate' => static fn(MathHelperInterface $math): string => $math->divide('1', '3', 4),
            'expected' => '0.3333',
        ];
    }

    #[DataProvider('provideMathConfigData')]
    public function testItUsesMathConfig(array $config, Closure $calculate, string $expected): void
    {
        $math = $this->getApplication(['easy-utils.math' => $config])
            ->make(MathHelperInterface::class);

        $actual = $calculate($math);

        self::assertSame($expected, $actual);
    }
}
