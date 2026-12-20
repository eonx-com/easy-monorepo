<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Bundle;

use EonX\EasyDoctrine\AwsRds\Resolver\AwsRdsConnectionParamsResolver;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class EasyDoctrineBundleAwsRdsTest extends AbstractUnitTestCase
{
    /**
     * @see testAwsRdsConnectionParamsResolverGetsEnabledFeaturesOnly
     */
    public static function provideAwsRdsConnectionParamsResolverData(): iterable
    {
        yield 'IAM and SSL' => ['aws_rds_enable', null, 'verify-full', true];

        yield 'IAM only' => ['aws_rds_iam', 'rds-user', null, false];

        yield 'SSL only' => ['aws_rds_ssl', null, 'verify-ca', true];
    }

    #[DataProvider('provideAwsRdsConnectionParamsResolverData')]
    public function testAwsRdsConnectionParamsResolverGetsEnabledFeaturesOnly(
        string $environment,
        ?string $expectedAwsUsername,
        ?string $expectedSslMode,
        bool $expectedCertificateAuthorityProvider,
    ): void {
        self::bootKernel(['environment' => $environment]);

        $resolver = self::getService(AwsRdsConnectionParamsResolver::class);

        self::assertSame($expectedAwsUsername, self::getPrivatePropertyValue($resolver, 'awsUsername'));
        self::assertSame($expectedSslMode, self::getPrivatePropertyValue($resolver, 'sslMode'));
        self::assertSame(
            $expectedCertificateAuthorityProvider,
            self::getPrivatePropertyValue($resolver, 'certificateAuthorityProvider') !== null
        );
    }
}
