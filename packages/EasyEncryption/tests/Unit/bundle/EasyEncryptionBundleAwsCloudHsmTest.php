<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Unit\Bundle;

use EonX\EasyEncryption\AwsCloudHsm\Configurator\AwsCloudHsmSdkConfigurator;
use EonX\EasyEncryption\Tests\Unit\AbstractSymfonyTestCase;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;

final class EasyEncryptionBundleAwsCloudHsmTest extends AbstractSymfonyTestCase
{
    use PrivatePropertyAccessTrait;

    public function testAwsCloudHsmSdkConfiguratorAcceptsIntegerServerPort(): void
    {
        $container = $this->getKernel([__DIR__ . '/../../Fixture/config/aws_cloud_hsm_integer_server_port.php'])
            ->getContainer();

        $configurator = $container->get(AwsCloudHsmSdkConfigurator::class);

        self::assertSame('hsm2m', self::getPrivatePropertyValue($configurator, 'clusterType'));
        self::assertSame(2225, self::getPrivatePropertyValue($configurator, 'serverPort'));
    }
}
