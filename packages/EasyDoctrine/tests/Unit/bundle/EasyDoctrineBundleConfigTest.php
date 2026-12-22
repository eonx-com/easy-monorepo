<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Bundle;

use EonX\EasyDoctrine\AwsRds\Enum\AwsRdsOption;
use EonX\EasyDoctrine\AwsRds\Provider\AwsRdsAuthTokenCredentialsProviderInterface;
use EonX\EasyDoctrine\AwsRds\Resolver\AwsRdsConnectionParamsResolver;
use EonX\EasyDoctrine\Bundle\EasyDoctrineBundle;
use EonX\EasyDoctrine\Bundle\Enum\ConfigParam;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use Monolog\Handler\TestHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

#[WithEnvironmentVariable('AWS_ACCESS_KEY_ID', 'some-access-key-id')]
#[WithEnvironmentVariable('AWS_SECRET_ACCESS_KEY', 'some-secret-access-key')]
final class EasyDoctrineBundleConfigTest extends AbstractUnitTestCase
{
    /**
     * @see testItThrowsExceptionWhenConfigIsInvalid
     */
    public static function provideInvalidConfigData(): iterable
    {
        yield 'Unknown option' => [
            'config' => ['some_option' => true],
            'expectedMessage' => 'Unrecognized option "some_option" under "easy_doctrine".',
        ];

        yield 'Token lifetime is not an integer' => [
            'config' => [
                'aws_rds' => [
                    'iam' => ['auth_token_lifetime_in_minutes' => 'some-value'],
                ],
            ],
            'expectedMessage' => 'Invalid type for path "easy_doctrine.aws_rds.iam.auth_token_lifetime_in_minutes".',
        ];

        yield 'Deferred dispatcher entity is not a string' => [
            'config' => ['deferred_dispatcher_entities' => [123]],
            'expectedMessage' => 'Invalid type for path "easy_doctrine.deferred_dispatcher_entities.0".',
        ];

        yield 'Lazy entity manager is not a boolean' => [
            'config' => [
                'entity_manager' => ['lazy' => 'some-value'],
            ],
            'expectedMessage' => 'Invalid type for path "easy_doctrine.entity_manager.lazy".',
        ];
    }

    public function testItSetsDefaultAwsRdsParameters(): void
    {
        self::bootKernel(['environment' => 'aws_rds_enable']);
        $container = self::getContainer();

        self::assertNull($container->getParameter(ConfigParam::AwsRdsIamAssumeRoleArn->value));
        self::assertSame(900, $container->getParameter(ConfigParam::AwsRdsIamAssumeRoleDurationSeconds->value));
        self::assertNull($container->getParameter(ConfigParam::AwsRdsIamAssumeRoleRegion->value));
        self::assertNull($container->getParameter(ConfigParam::AwsRdsIamAssumeRoleSessionName->value));
        self::assertSame(10, $container->getParameter(ConfigParam::AwsRdsIamAuthTokenLifetimeInMinutes->value));
        self::assertSame('ap-southeast-2', $container->getParameter(ConfigParam::AwsRdsIamAwsRegion->value));
        self::assertNull($container->getParameter(ConfigParam::AwsRdsIamAwsUsername->value));
        self::assertSame('verify-full', $container->getParameter(ConfigParam::AwsRdsSslMode->value));
    }

    public function testItSetsDefaultCertificateAuthorityPath(): void
    {
        $container = self::loadExtension([
            'aws_rds' => ['ssl' => true],
        ]);

        self::assertSame(
            '%kernel.cache_dir%/rds-combined-ca-bundle.pem',
            $container->getParameter(ConfigParam::AwsRdsSslCaPath->value)
        );
    }

    #[DataProvider('provideInvalidConfigData')]
    public function testItThrowsExceptionWhenConfigIsInvalid(array $config, string $expectedMessage): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage($expectedMessage);

        self::loadExtension($config);
    }

    public function testItUsesCustomAssumeRoleConfig(): void
    {
        self::bootKernel(['environment' => 'aws_rds_custom']);
        $logHandler = self::getService('some_log_handler');
        self::assertInstanceOf(TestHandler::class, $logHandler);
        $logHandler->clear();

        self::getService(AwsRdsAuthTokenCredentialsProviderInterface::class)->provide('us-east-1', []);

        $records = $logHandler->getRecords();
        self::assertCount(1, $records);
        self::assertSame(
            [
                'durationSeconds' => 1200,
                'region' => 'us-west-2',
                'roleArn' => 'some-role-arn',
                'sessionName' => 'some-session-name',
            ],
            $records[0]->context
        );
    }

    public function testItUsesCustomAwsRdsConfig(): void
    {
        self::bootKernel(['environment' => 'aws_rds_custom']);
        $logHandler = self::getService('some_log_handler');
        self::assertInstanceOf(TestHandler::class, $logHandler);
        $logHandler->clear();

        $params = self::getService(AwsRdsConnectionParamsResolver::class)->resolve([
            'driver' => 'pdo_pgsql',
            'driverOptions' => [
                AwsRdsOption::AssumeRoleArn->value => '',
            ],
            'host' => 'some-host',
            'port' => 5432,
            'user' => 'some-user',
        ]);

        self::assertSame('some-aws-username', $params['user']);
        self::assertStringStartsWith(
            'some-host:5432/?Action=connect&DBUser=some-aws-username&',
            $params['password']
        );
        self::assertStringContainsString('%2Fus-east-1%2Frds-db%2F', $params['password']);
        self::assertStringContainsString('X-Amz-Expires=300', $params['password']);
        self::assertSame(
            ['some-iam-channel', 'some-iam-channel', 'some-ssl-channel'],
            \array_column($logHandler->getRecords(), 'channel')
        );
    }

    private static function loadExtension(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.build_dir' => \sys_get_temp_dir(),
            'kernel.bundles' => [],
            'kernel.environment' => 'test',
        ]));

        new EasyDoctrineBundle()
            ->getContainerExtension()?->load([$config], $container);

        return $container;
    }
}
