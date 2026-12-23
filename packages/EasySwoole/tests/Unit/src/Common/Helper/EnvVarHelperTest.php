<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Common\Helper;

use EonX\EasySwoole\Common\Helper\EnvVarHelper;
use EonX\EasySwoole\Common\Helper\OptionHelper;
use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class EnvVarHelperTest extends AbstractUnitTestCase
{
    /**
     * @see testLoadEnvVars
     */
    public static function provideLoadEnvVarsData(): iterable
    {
        yield 'simple test' => [
            [
                'SECRET_TEST' => '{"TEST":"test"}',
            ],
            [
                'TEST' => 'test',
            ],
        ];

        yield 'simple test all lowercase' => [
            [
                'secret_test' => '{"TEST_1":"test"}',
            ],
            [
                'TEST_1' => 'test',
            ],
        ];

        yield 'simple test some lowercase' => [
            [
                'secret_TEST' => '{"TEST_2":"test"}',
            ],
            [
                'TEST_2' => 'test',
            ],
        ];

        yield 'several secrets' => [
            [
                'SECRET_FIRST' => '{"TEST_1":"first"}',
                'SECRET_SECOND' => '{"TEST_2":"second"}',
            ],
            [
                'TEST_1' => 'first',
                'TEST_2' => 'second',
            ],
        ];

        yield 'several jsonSecrets' => [
            [
                'SOME_FIRST' => '{"TEST_1":"first"}',
                'SOME_SECOND' => '{"TEST_2":"second"}',
            ],
            [
                'TEST_1' => 'first',
                'TEST_2' => 'second',
            ],
            [
                'SOME_FIRST',
                'SOME_SECOND',
            ],
        ];

        yield 'jsonSecret with delimiters' => [
            [
                'SOME_SECRET' => '{"TEST":"test"}',
            ],
            [
                'TEST' => 'test',
            ],
            [
                '/^SOME_SECRET$/',
            ],
        ];

        yield 'custom jsonSecret matching only 1 env var' => [
            [
                'SECRET_TEST' => '{"TEST":"test"}',
                'NOT_SECRET_TEST' => '{"TEST_1":"test", "TEST_2":"test"}',
            ],
            [
                'TEST_1' => 'test',
                'TEST_2' => 'test',
            ],
            [
                'NOT_SECRET_.+',
            ],
        ];
    }

    /**
     * @param string[]|null $jsonSecrets
     */
    #[DataProvider('provideLoadEnvVarsData')]
    public function testLoadEnvVars(array $secrets, array $expected, ?array $jsonSecrets = null): void
    {
        foreach ($secrets as $name => $value) {
            $_SERVER[$name] = $value;
        }

        if ($jsonSecrets !== null) {
            OptionHelper::setOption('json_secrets', $jsonSecrets);
        }

        EnvVarHelper::loadEnvVars(
            OptionHelper::getArray('json_secrets'),
            outputEnabled: false,
        );

        foreach ($expected as $key => $value) {
            self::assertEquals($value, $_ENV[$key]);
            self::assertEquals($value, $_SERVER[$key]);

            unset($_ENV[$key], $_SERVER[$key]);
        }
    }

    public function testLoadEnvVarsOutputsNames(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            $_SERVER['SECRET_TEST'] = '{"test_1":"some-value","TEST_2":"other-value"}';

            EonX\EasySwoole\Common\Helper\EnvVarHelper::loadEnvVars(['SECRET_.+']);
            PHP);

        self::assertSame(
            "[php.swoole] Loading env var TEST_1 from SECRET_TEST\n"
            . "[php.swoole] Loading env var TEST_2 from SECRET_TEST\n",
            $output
        );
    }

    public function testLoadEnvVarsRemovesSecret(): void
    {
        $_SERVER['SECRET_TEST'] = '{"TEST":"test"}';

        EnvVarHelper::loadEnvVars(['SECRET_.+'], outputEnabled: false);

        self::assertArrayNotHasKey('SECRET_TEST', $_SERVER);
        unset($_ENV['TEST'], $_SERVER['TEST']);
    }

    public function testLoadEnvVarsResolvesVariables(): void
    {
        $_SERVER['SECRET_TEST'] = '{"TEST_HOST":"example.com"}';
        $_SERVER['TEST_SERVER_URL'] = 'https://${TEST_HOST}/server';
        $_ENV['TEST_ENV_URL'] = 'https://${TEST_HOST}/env';

        EnvVarHelper::loadEnvVars(['SECRET_.+'], outputEnabled: false);

        $results = [$_SERVER['TEST_SERVER_URL'], $_ENV['TEST_ENV_URL']];
        unset($_ENV['TEST_ENV_URL'], $_ENV['TEST_HOST'], $_SERVER['TEST_HOST'], $_SERVER['TEST_SERVER_URL']);
        self::assertSame(['https://example.com/server', 'https://example.com/env'], $results);
    }
}
