<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Laravel\Math\Helper;

use EonX\EasyUtils\Math\Helper\MathHelperInterface;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyUtils\Tests\Unit\Laravel\LaravelTestCaseTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class ConfiguredMathHelperTest extends AbstractUnitTestCase
{
    use LaravelTestCaseTrait;

    /**
     * @see testItCastsStringConfigValues
     */
    public static function provideStringConfigData(): iterable
    {
        yield 'round_precision' => [
            'config' => [
                'round_precision' => '2',
            ],
            'method' => 'round',
            'arguments' => ['1.234'],
            'expected' => '1.23',
        ];
        yield 'round_mode' => [
            'config' => [
                'round_mode' => (string) \PHP_ROUND_HALF_UP,
            ],
            'method' => 'round',
            'arguments' => ['2.5'],
            'expected' => '3',
        ];
        yield 'scale' => [
            'config' => [
                'scale' => '2',
            ],
            'method' => 'divide',
            'arguments' => ['1', '3', 4],
            'expected' => '0.3300',
        ];
    }

    #[DataProvider('provideStringConfigData')]
    public function testItCastsStringConfigValues(
        array $config,
        string $method,
        array $arguments,
        string $expected,
    ): void {
        $math = $this->getMath($config);

        $actual = $math->{$method}(...$arguments);

        self::assertSame($expected, $actual);
    }

    public function testItUsesRoundModeConfig(): void
    {
        $math = $this->getMath([
            'round_mode' => \PHP_ROUND_HALF_UP,
        ]);

        $actual = $math->round('2.5');

        self::assertSame('3', $actual);
    }

    public function testItUsesRoundPrecisionAndFormatSeparatorsConfig(): void
    {
        $math = $this->getMath([
            'format_decimal_separator' => ',',
            'format_thousands_separator' => ' ',
            'round_precision' => 2,
        ]);

        $actual = $math->round('1234.5');

        self::assertSame('1 234,50', $actual);
    }

    public function testItUsesScaleConfig(): void
    {
        $math = $this->getMath([
            'scale' => 2,
        ]);

        $actual = $math->divide('1', '3', 4);

        self::assertSame('0.3300', $actual);
    }

    private function getMath(array $config): MathHelperInterface
    {
        return $this->getApplication(['easy-utils.math' => $config])
            ->make(MathHelperInterface::class);
    }
}
