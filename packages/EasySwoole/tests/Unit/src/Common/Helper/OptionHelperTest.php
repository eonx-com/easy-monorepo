<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Common\Helper;

use EonX\EasySwoole\Common\Helper\OptionHelper;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class OptionHelperTest extends AbstractUnitTestCase
{
    /**
     * @see testGetArray
     */
    public static function provideGetArrayData(): iterable
    {
        yield 'Array from null' => [
            [],
            'some_option',
            [],
        ];

        yield 'Array from scalar' => [
            ['some_option' => 5],
            'some_option',
            [5],
        ];

        yield 'Array from string' => [
            ['some_option' => 'first,second'],
            'some_option',
            ['first', 'second'],
        ];

        yield 'Empty values preserved' => [
            [
                'settings' => [
                    'max_request' => 0,
                    'empty_string' => '',
                ],
            ],
            'settings',
            [
                'max_request' => 0,
                'empty_string' => '',
            ],
        ];
    }

    /**
     * @see testGetBoolean
     */
    public static function provideGetBooleanData(): iterable
    {
        yield 'True with boolean' => [
            ['test' => true],
            'test',
            true,
        ];

        yield 'True with string true' => [
            ['test' => 'true'],
            'test',
            true,
        ];

        yield 'True with string 1' => [
            ['test' => '1'],
            'test',
            true,
        ];

        yield 'True with integer 1' => [
            ['test' => 1],
            'test',
            true,
        ];

        yield 'True with integer more than 1' => [
            ['test' => 10],
            'test',
            true,
        ];

        yield 'True with small float' => [
            ['test' => 0.001],
            'test',
            true,
        ];

        yield 'False with boolean' => [
            ['test' => false],
            'test',
            false,
        ];

        yield 'False with string' => [
            ['test' => 'false'],
            'test',
            false,
        ];

        yield 'False with string 0' => [
            ['test' => '0'],
            'test',
            false,
        ];

        yield 'False with string negative' => [
            ['test' => '-1'],
            'test',
            false,
        ];

        yield 'False with integer 0' => [
            ['test' => 0],
            'test',
            false,
        ];

        yield 'False with integer negative' => [
            ['test' => -1],
            'test',
            false,
        ];

        yield 'False with small float negative' => [
            ['test' => -0.001],
            'test',
            false,
        ];

        yield 'False with non-existent key' => [
            ['test' => 'false'],
            'invalid',
            false,
        ];
    }

    /**
     * @see testGetStringNullable
     */
    public static function provideGetStringNullableData(): iterable
    {
        yield 'Null with empty string' => [['some_option' => ''], null];

        yield 'Null with integer' => [['some_option' => 5], null];

        yield 'Null with non-existent key' => [[], null];

        yield 'String' => [['some_option' => 'some-value'], 'some-value'];
    }

    /**
     * @see testIsset
     */
    public static function provideIssetData(): iterable
    {
        yield 'Simple isset true' => [
            ['test' => 'test'],
            'test',
            true,
        ];

        yield 'Simple isset false' => [
            ['test' => 'test'],
            'invalid',
            false,
        ];
    }

    #[DataProvider('provideGetArrayData')]
    public function testGetArray(array $options, string $key, array $expected): void
    {
        OptionHelper::setOptions($options);

        self::assertSame($expected, OptionHelper::getArray($key));
    }

    #[DataProvider('provideGetBooleanData')]
    public function testGetBoolean(array $options, string $key, bool $expected): void
    {
        OptionHelper::setOptions($options);

        self::assertSame($expected, OptionHelper::getBoolean($key));
    }

    public function testGetIntegerUsesOptionThenEnvVarThenDefault(): void
    {
        OptionHelper::setOptions([]);
        $defaultValue = OptionHelper::getInteger('port');
        $_ENV['SWOOLE_PORT'] = '9001';
        $envValue = OptionHelper::getInteger('port');
        $_SERVER['SWOOLE_PORT'] = '9002';
        $serverValue = OptionHelper::getInteger('port');
        $_SERVER['SOME_PORT'] = '9003';
        $customEnvVarValue = OptionHelper::getInteger('port', 'SOME_PORT');
        OptionHelper::setOption('port', '9004');
        $optionValue = OptionHelper::getInteger('port');
        unset($_ENV['SWOOLE_PORT'], $_SERVER['SWOOLE_PORT'], $_SERVER['SOME_PORT']);

        self::assertSame(
            [8080, 9001, 9002, 9003, 9004],
            [$defaultValue, $envValue, $serverValue, $customEnvVarValue, $optionValue]
        );
    }

    public function testGetString(): void
    {
        OptionHelper::setOptions(['some_option' => 5]);

        $result = OptionHelper::getString('some_option');

        self::assertSame('5', $result);
    }

    #[DataProvider('provideGetStringNullableData')]
    public function testGetStringNullable(array $options, ?string $expected): void
    {
        OptionHelper::setOptions($options);

        self::assertSame($expected, OptionHelper::getStringNullable('some_option'));
    }

    #[DataProvider('provideIssetData')]
    public function testIsset(array $options, string $issetKey, bool $expected): void
    {
        OptionHelper::setOptions($options);

        self::assertSame($expected, OptionHelper::isset($issetKey));
    }
}
