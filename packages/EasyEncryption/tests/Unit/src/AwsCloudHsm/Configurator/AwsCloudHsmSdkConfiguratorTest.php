<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Unit\AwsCloudHsm\Configurator;

use EonX\EasyEncryption\AwsCloudHsm\Builder\AwsCloudHsmSdkOptionsBuilder;
use EonX\EasyEncryption\AwsCloudHsm\Configurator\AwsCloudHsmSdkConfigurator;
use EonX\EasyEncryption\AwsCloudHsm\Exception\AwsCloudHsmInvalidConfigurationException;
use EonX\EasyEncryption\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class AwsCloudHsmSdkConfiguratorTest extends AbstractUnitTestCase
{
    /**
     * @see testItThrowsExceptionOnUnsupportedValue
     */
    public static function provideUnsupportedValueData(): iterable
    {
        yield 'Unsupported cluster type' => [
            'clusterType' => 'abc',
            'serverPort' => 2223,
            'expectedMessage' => 'The CloudHSM cluster type "abc" is not supported. Supported types: hsm1, hsm2m.',
        ];

        yield 'Unsupported server port' => [
            'clusterType' => 'hsm2m',
            'serverPort' => 0,
            'expectedMessage' => 'The CloudHSM server port "0" is not supported. Supported ports: 2223, 2225.',
        ];
    }

    #[DataProvider('provideUnsupportedValueData')]
    public function testItThrowsExceptionOnUnsupportedValue(
        string $clusterType,
        int $serverPort,
        string $expectedMessage,
    ): void {
        $optionsBuilder = new AwsCloudHsmSdkOptionsBuilder('/path/to/ca.crt');

        $this->expectException(AwsCloudHsmInvalidConfigurationException::class);
        $this->expectExceptionMessage($expectedMessage);

        new AwsCloudHsmSdkConfigurator(
            awsCloudHsmSdkOptionsBuilder: $optionsBuilder,
            clusterType: $clusterType,
            serverPort: $serverPort
        );
    }
}
