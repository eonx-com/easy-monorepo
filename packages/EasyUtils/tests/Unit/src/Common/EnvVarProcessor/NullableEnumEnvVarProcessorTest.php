<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Common\EnvVarProcessor;

use EonX\EasyUtils\Common\EnvVarProcessor\NullableEnumEnvVarProcessor;
use EonX\EasyUtils\Tests\Fixture\App\Enum\ThemeColor;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use Symfony\Component\DependencyInjection\Exception\RuntimeException;

final class NullableEnumEnvVarProcessorTest extends AbstractUnitTestCase
{
    /**
     * @see testGetEnvThrowsException
     */
    public static function provideInvalidEnvVars(): iterable
    {
        yield 'Unsupported prefix' => [
            'prefix' => 'enum',
            'name' => ThemeColor::class . ':THEME_COLOR',
            'value' => 'dark',
            'expectedMessage' => \sprintf(
                'Unsupported env var prefix "enum" for env name "%s:THEME_COLOR".',
                ThemeColor::class
            ),
        ];

        yield 'Without enum class' => [
            'prefix' => 'nullable_enum',
            'name' => 'THEME_COLOR',
            'value' => 'dark',
            'expectedMessage' => 'Invalid env "enum:THEME_COLOR": a "BackedEnum" class-string should be provided.',
        ];

        yield 'Class is not backed enum' => [
            'prefix' => 'nullable_enum',
            'name' => stdClass::class . ':THEME_COLOR',
            'value' => 'dark',
            'expectedMessage' => '"stdClass" is not a "BackedEnum".',
        ];

        yield 'Value is not string or int' => [
            'prefix' => 'nullable_enum',
            'name' => ThemeColor::class . ':json:THEME_COLOR',
            'value' => ['dark'],
            'expectedMessage' => 'Resolved value of "json:THEME_COLOR" did not result in a string or int value.',
        ];
    }

    #[DataProvider('provideInvalidEnvVars')]
    public function testGetEnvThrowsException(
        string $prefix,
        string $name,
        mixed $value,
        string $expectedMessage,
    ): void {
        $sut = new NullableEnumEnvVarProcessor();
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($expectedMessage);

        $sut->getEnv($prefix, $name, static fn(string $name): mixed => $value);
    }
}
