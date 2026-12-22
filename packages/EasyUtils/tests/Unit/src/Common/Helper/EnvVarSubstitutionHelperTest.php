<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Common\Helper;

use EonX\EasyUtils\Common\Helper\EnvVarSubstitutionHelper;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use RuntimeException;

final class EnvVarSubstitutionHelperTest extends AbstractUnitTestCase
{
    protected function tearDown(): void
    {
        EnvVarSubstitutionHelper::setMaxAttempts(100);

        parent::tearDown();
    }

    /**
     * @see testResolveVariablesThrowsException
     */
    public static function provideInvalidValues(): iterable
    {
        yield 'Unclosed brace' => [
            'value' => '${EASY_UTILS_TEST_HOST',
            'expectedMessage' => 'Unclosed braces on variable expansion',
        ];

        yield 'Unsupported character in default value' => [
            'value' => '${EASY_UTILS_TEST_HOST:-"localhost"}',
            'expectedMessage' => 'Unsupported character """ found in the default value of variable '
                . '"$EASY_UTILS_TEST_HOST".',
        ];
    }

    /**
     * @see testResolveVariables
     */
    public static function provideResolveVariablesData(): iterable
    {
        yield 'With $ in value' => [
            ['password' => 'qLiByxT5Gg11zt$2PjHb952nnVEZK'],
            ['password' => 'qLiByxT5Gg11zt$2PjHb952nnVEZK'],
        ];

        yield 'Without variables' => [
            ['DEBUG' => true, 'NAME' => 'some-name'],
            ['DEBUG' => true, 'NAME' => 'some-name'],
        ];

        yield 'Variable is resolved from other value' => [
            ['EASY_UTILS_TEST_HOST' => 'example.com', 'URL' => 'https://$EASY_UTILS_TEST_HOST/path'],
            ['EASY_UTILS_TEST_HOST' => 'example.com', 'URL' => 'https://example.com/path'],
        ];

        yield 'Variable is defined later' => [
            ['API_URL' => 'https://$EASY_UTILS_TEST_HOST/path', 'EASY_UTILS_TEST_HOST' => 'example.com'],
            ['API_URL' => 'https://example.com/path', 'EASY_UTILS_TEST_HOST' => 'example.com'],
        ];

        yield 'Variable with braces' => [
            ['EASY_UTILS_TEST_HOST' => 'example', 'URL' => '${EASY_UTILS_TEST_HOST}com'],
            ['EASY_UTILS_TEST_HOST' => 'example', 'URL' => 'examplecom'],
        ];

        yield 'Closing brace after variable without braces is kept' => [
            ['EASY_UTILS_TEST_HOST' => 'example.com', 'JSON' => '{$EASY_UTILS_TEST_HOST}'],
            ['EASY_UTILS_TEST_HOST' => 'example.com', 'JSON' => '{example.com}'],
        ];

        yield 'Escaped variable is not resolved' => [
            ['EASY_UTILS_TEST_HOST' => 'example.com', 'URL' => 'https://\\$EASY_UTILS_TEST_HOST'],
            ['EASY_UTILS_TEST_HOST' => 'example.com', 'URL' => 'https://$EASY_UTILS_TEST_HOST'],
        ];

        yield 'Undefined variable is kept' => [
            ['URL' => 'https://$EASY_UTILS_TEST_UNDEFINED'],
            ['URL' => 'https://$EASY_UTILS_TEST_UNDEFINED'],
        ];

        yield 'Default value of undefined variable' => [
            ['URL' => 'https://${EASY_UTILS_TEST_HOST:-localhost}'],
            ['URL' => 'https://localhost'],
        ];

        yield 'Default value of defined variable is ignored' => [
            ['EASY_UTILS_TEST_HOST' => 'example.com', 'URL' => 'https://${EASY_UTILS_TEST_HOST:-localhost}'],
            ['EASY_UTILS_TEST_HOST' => 'example.com', 'URL' => 'https://example.com'],
        ];

        yield 'Default value is assigned to undefined variable' => [
            ['URL' => 'https://${EASY_UTILS_TEST_HOST:=localhost}'],
            ['EASY_UTILS_TEST_HOST' => 'localhost', 'URL' => 'https://localhost'],
        ];
    }

    #[DataProvider('provideResolveVariablesData')]
    public function testResolveVariables(array $input, array $expected): void
    {
        self::assertSame($expected, EnvVarSubstitutionHelper::resolveVariables($input));
    }

    public function testResolveVariablesStopsAfterMaxAttempts(): void
    {
        EnvVarSubstitutionHelper::setMaxAttempts(1);

        $result = EnvVarSubstitutionHelper::resolveVariables([
            'API_URL' => 'https://$EASY_UTILS_TEST_HOST',
            'EASY_UTILS_TEST_HOST' => 'example.com',
        ]);

        self::assertSame(
            [
                'API_URL' => 'https://$EASY_UTILS_TEST_HOST',
                'EASY_UTILS_TEST_HOST' => 'example.com',
            ],
            $result
        );
    }

    #[DataProvider('provideInvalidValues')]
    public function testResolveVariablesThrowsException(string $value, string $expectedMessage): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($expectedMessage);

        EnvVarSubstitutionHelper::resolveVariables([
            'URL' => $value,
        ]);
    }

    #[WithEnvironmentVariable('EASY_UTILS_TEST_HOST', 'env.example.com')]
    public function testResolveVariablesUsesEnvironmentVariable(): void
    {
        $result = EnvVarSubstitutionHelper::resolveVariables([
            'EASY_UTILS_TEST_HOST' => 'example.com',
            'URL' => 'https://$EASY_UTILS_TEST_HOST',
        ]);

        self::assertSame('https://env.example.com', $result['URL']);
    }

    #[BackupGlobals(true)]
    public function testResolveVariablesUsesOnlyHttpVariablesFromServer(): void
    {
        $_SERVER['HTTP_EASY_UTILS_TEST'] = 'some-header';
        $_SERVER['EASY_UTILS_TEST'] = 'some-value';

        $result = EnvVarSubstitutionHelper::resolveVariables([
            'HEADER' => '$HTTP_EASY_UTILS_TEST',
            'OTHER' => '$EASY_UTILS_TEST',
        ]);

        self::assertSame(
            [
                'HEADER' => 'some-header',
                'OTHER' => '$EASY_UTILS_TEST',
            ],
            $result
        );
    }
}
