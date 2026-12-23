<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\AwsRds\Resolver;

use EonX\EasyDoctrine\AwsRds\Enum\AwsRdsOption;
use EonX\EasyDoctrine\AwsRds\Provider\AwsRdsCertificateAuthorityProvider;
use EonX\EasyDoctrine\AwsRds\Resolver\AwsRdsConnectionParamsResolver;
use EonX\EasyDoctrine\Tests\Fixture\App\Provider\DummyAwsRdsAuthTokenProvider;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use Pdo\Mysql;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

final class AwsRdsConnectionParamsResolverTest extends AbstractUnitTestCase
{
    private const array PARAMS = [
        'driver' => 'pdo_pgsql',
        'driverOptions' => [],
        'password' => 'some-password',
        'user' => 'some-user',
    ];

    private const array PARAMS_WITHOUT_IAM = [
        'driver' => 'pdo_pgsql',
        'driverOptions' => [],
        'password' => 'some-password',
        'user' => 'some-user',
        'sslmode' => 'verify-full',
        'sslrootcert' => __FILE__,
    ];

    private const array PARAMS_WITHOUT_SSL = [
        'driver' => 'pdo_pgsql',
        'driverOptions' => [],
        'password' => 'dummy-auth-token',
        'user' => 'some-aws-username',
    ];

    private array $envVariables;

    private array $serverVariables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->envVariables = $_ENV;
        $this->serverVariables = $_SERVER;
        unset(
            $_ENV['EASY_DOCTRINE_AWS_RDS_IAM_ENABLED'],
            $_ENV['EASY_DOCTRINE_AWS_RDS_SSL_ENABLED'],
            $_SERVER['EASY_DOCTRINE_AWS_RDS_IAM_ENABLED'],
            $_SERVER['EASY_DOCTRINE_AWS_RDS_SSL_ENABLED']
        );
    }

    protected function tearDown(): void
    {
        $_ENV = $this->envVariables;
        $_SERVER = $this->serverVariables;

        parent::tearDown();
    }

    /**
     * @see testResolveIgnoresFeatureDisabledForConnection
     */
    public static function provideDisabledOptionData(): iterable
    {
        yield 'IAM' => [
            'option' => AwsRdsOption::IamEnabled,
            'expectedParams' => self::PARAMS_WITHOUT_IAM,
        ];

        yield 'SSL' => [
            'option' => AwsRdsOption::SslEnabled,
            'expectedParams' => self::PARAMS_WITHOUT_SSL,
        ];
    }

    /**
     * @see testResolveIgnoresFeatureDisabledByEnvVariable
     * @see testResolveIgnoresFeatureDisabledByServerVariable
     */
    public static function provideDisabledVariableData(): iterable
    {
        yield 'IAM' => [
            'variable' => 'EASY_DOCTRINE_AWS_RDS_IAM_ENABLED',
            'expectedParams' => self::PARAMS_WITHOUT_IAM,
        ];

        yield 'SSL' => [
            'variable' => 'EASY_DOCTRINE_AWS_RDS_SSL_ENABLED',
            'expectedParams' => self::PARAMS_WITHOUT_SSL,
        ];
    }

    #[DataProvider('provideDisabledVariableData')]
    public function testResolveIgnoresFeatureDisabledByEnvVariable(string $variable, array $expectedParams): void
    {
        $_ENV[$variable] = 'disabled';
        $sut = self::createResolver();

        $result = $sut->resolve(self::PARAMS);

        self::assertSame($expectedParams, $result);
    }

    #[DataProvider('provideDisabledVariableData')]
    public function testResolveIgnoresFeatureDisabledByServerVariable(string $variable, array $expectedParams): void
    {
        $_SERVER[$variable] = 'disabled';
        $sut = self::createResolver();

        $result = $sut->resolve(self::PARAMS);

        self::assertSame($expectedParams, $result);
    }

    #[DataProvider('provideDisabledOptionData')]
    public function testResolveIgnoresFeatureDisabledForConnection(AwsRdsOption $option, array $expectedParams): void
    {
        $sut = self::createResolver();

        $result = $sut->resolve([
            ...self::PARAMS,
            'driverOptions' => [
                $option->value => false,
            ],
        ]);

        self::assertSame($expectedParams, $result);
    }

    public function testResolveOverridesConfigWithDriverOptions(): void
    {
        $sut = self::createResolver();

        $result = $sut->resolve([
            ...self::PARAMS,
            'driverOptions' => [
                'some-option' => 'some-value',
                AwsRdsOption::SslMode->value => 'verify-ca',
                AwsRdsOption::Username->value => 'some-other-aws-username',
            ],
        ]);

        self::assertSame(
            [
                'driver' => 'pdo_pgsql',
                'driverOptions' => ['some-option' => 'some-value'],
                'password' => 'dummy-auth-token',
                'user' => 'some-other-aws-username',
                'sslmode' => 'verify-ca',
                'sslrootcert' => __FILE__,
            ],
            $result
        );
    }

    #[RequiresPhpExtension('pdo_mysql')]
    public function testResolveSetsSslCaDriverOptionForPdoMysqlWithoutDeprecation(): void
    {
        $_SERVER['EASY_DOCTRINE_AWS_RDS_SSL_ENABLED'] = 'enabled';
        $caPath = __FILE__;
        $sut = new AwsRdsConnectionParamsResolver(
            certificateAuthorityProvider: new AwsRdsCertificateAuthorityProvider($caPath)
        );
        $deprecations = [];
        \set_error_handler(
            static function (int $errno, string $errstr) use (&$deprecations): bool {
                $deprecations[] = $errstr;

                return true;
            },
            \E_DEPRECATED | \E_USER_DEPRECATED
        );

        try {
            $result = $sut->resolve([
                'driver' => 'pdo_mysql',
                'driverOptions' => [
                    AwsRdsOption::SslEnabled->value => true,
                ],
            ]);
        } finally {
            \restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertSame(
            [
                'driver' => 'pdo_mysql',
                'driverOptions' => [Mysql::ATTR_SSL_CA => $caPath],
            ],
            $result
        );
    }

    public function testResolveUsesConnectionUserAndNoSslModeByDefault(): void
    {
        $sut = new AwsRdsConnectionParamsResolver(
            new DummyAwsRdsAuthTokenProvider(),
            certificateAuthorityProvider: new AwsRdsCertificateAuthorityProvider(__FILE__)
        );

        $result = $sut->resolve(self::PARAMS);

        self::assertSame(
            [
                'driver' => 'pdo_pgsql',
                'driverOptions' => [],
                'password' => 'dummy-auth-token',
                'user' => 'some-user',
                'sslrootcert' => __FILE__,
            ],
            $result
        );
    }

    private static function createResolver(): AwsRdsConnectionParamsResolver
    {
        return new AwsRdsConnectionParamsResolver(
            new DummyAwsRdsAuthTokenProvider(),
            'verify-full',
            new AwsRdsCertificateAuthorityProvider(__FILE__),
            'some-aws-username'
        );
    }
}
