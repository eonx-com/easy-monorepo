<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Bundle;

use EonX\EasyDoctrine\AwsRds\Resolver\AwsRdsConnectionParamsResolver;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class EasyDoctrineBundleAwsRdsTest extends AbstractUnitTestCase
{
    /**
     * @see testAwsRdsConnectionParamsResolverAppliesEnabledFeaturesOnly
     */
    public static function provideAwsRdsConnectionParamsResolverData(): iterable
    {
        $configDir = \dirname(__DIR__, 2) . '/Fixture/app/config/packages';

        yield 'IAM and SSL' => [
            'environment' => 'aws_rds_enable',
            'expectedParams' => [
                'driver' => 'pdo_pgsql',
                'password' => 'dummy-auth-token',
                'sslmode' => 'verify-full',
                'sslrootcert' => $configDir . '/aws_rds_enable/easy_doctrine.php',
                'user' => 'app',
            ],
        ];

        yield 'IAM only' => [
            'environment' => 'aws_rds_iam',
            'expectedParams' => [
                'driver' => 'pdo_pgsql',
                'password' => 'dummy-auth-token',
                'user' => 'rds-user',
            ],
        ];

        yield 'SSL only' => [
            'environment' => 'aws_rds_ssl',
            'expectedParams' => [
                'driver' => 'pdo_pgsql',
                'password' => 'secret',
                'sslmode' => 'verify-ca',
                'sslrootcert' => $configDir . '/aws_rds_ssl/easy_doctrine.php',
                'user' => 'app',
            ],
        ];
    }

    #[DataProvider('provideAwsRdsConnectionParamsResolverData')]
    public function testAwsRdsConnectionParamsResolverAppliesEnabledFeaturesOnly(
        string $environment,
        array $expectedParams,
    ): void {
        self::bootKernel(['environment' => $environment]);
        $resolver = self::getService(AwsRdsConnectionParamsResolver::class);

        $result = $resolver->resolve([
            'driver' => 'pdo_pgsql',
            'password' => 'secret',
            'user' => 'app',
        ]);

        \ksort($result);
        self::assertSame($expectedParams, $result);
    }
}
