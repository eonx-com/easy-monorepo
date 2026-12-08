<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\AwsRds\Resolver;

use EonX\EasyDoctrine\AwsRds\Enum\AwsRdsOption;
use EonX\EasyDoctrine\AwsRds\Provider\AwsRdsCertificateAuthorityProvider;
use EonX\EasyDoctrine\AwsRds\Resolver\AwsRdsConnectionParamsResolver;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use Pdo\Mysql;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

final class AwsRdsConnectionParamsResolverTest extends AbstractUnitTestCase
{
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
        self::assertSame([Mysql::ATTR_SSL_CA => $caPath], $result['driverOptions']);
    }
}
