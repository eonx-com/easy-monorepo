<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Unit\AwsCloudHsm\Builder;

use EonX\EasyEncryption\AwsCloudHsm\Builder\AwsCloudHsmSdkOptionsBuilder;
use EonX\EasyEncryption\AwsCloudHsm\Exception\AwsCloudHsmInvalidConfigurationException;
use EonX\EasyEncryption\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class AwsCloudHsmSdkOptionsBuilderTest extends AbstractUnitTestCase
{
    /**
     * @see testBuildThrowsOnInvalidConfiguration
     */
    public static function provideInvalidConfigurationData(): iterable
    {
        yield 'CA cert file does not exist' => [
            'arguments' => [
                'caCertFile' => '/some-missing-ca.crt',
                'ipAddress' => '10.0.0.1',
            ],
            'expectedMessage' => 'Given CA Cert filename "/some-missing-ca.crt" does not exist',
        ];

        yield 'no IP address and no cluster id' => [
            'arguments' => [
                'caCertFile' => __FILE__,
            ],
            'expectedMessage' => 'At least HSM IP address or CloudHSM cluster id has to be set',
        ];

        yield 'empty IP address and empty cluster id' => [
            'arguments' => [
                'caCertFile' => __FILE__,
                'clusterId' => '',
                'ipAddress' => '',
            ],
            'expectedMessage' => 'At least HSM IP address or CloudHSM cluster id has to be set',
        ];

        yield 'IP address and cluster id' => [
            'arguments' => [
                'caCertFile' => __FILE__,
                'clusterId' => 'some-cluster-id',
                'ipAddress' => '10.0.0.1',
            ],
            'expectedMessage' => 'Both HSM IP address and CloudHSM cluster id options cannot be set at the same time',
        ];

        yield 'client cert without client key' => [
            'arguments' => [
                'caCertFile' => __FILE__,
                'ipAddress' => '10.0.0.1',
                'serverClientCertFile' => __FILE__,
            ],
            'expectedMessage' => 'Both Server Client Cert and Key must be set at the same time',
        ];

        yield 'client key without client cert' => [
            'arguments' => [
                'caCertFile' => __FILE__,
                'ipAddress' => '10.0.0.1',
                'serverClientKeyFile' => __FILE__,
            ],
            'expectedMessage' => 'Both Server Client Cert and Key must be set at the same time',
        ];

        yield 'client cert file does not exist' => [
            'arguments' => [
                'caCertFile' => __FILE__,
                'ipAddress' => '10.0.0.1',
                'serverClientCertFile' => '/some-missing-client.crt',
                'serverClientKeyFile' => __FILE__,
            ],
            'expectedMessage' => 'Filename "/some-missing-client.crt" for option "--server-client-cert-file"'
                . ' does not exist',
        ];

        yield 'client key file does not exist' => [
            'arguments' => [
                'caCertFile' => __FILE__,
                'ipAddress' => '10.0.0.1',
                'serverClientCertFile' => __FILE__,
                'serverClientKeyFile' => '/some-missing-client.key',
            ],
            'expectedMessage' => 'Filename "/some-missing-client.key" for option "--server-client-key-file"'
                . ' does not exist',
        ];
    }

    public function testBuildSucceedsWithAllOptions(): void
    {
        $sut = new AwsCloudHsmSdkOptionsBuilder(
            caCertFile: __FILE__,
            disableKeyAvailabilityCheck: true,
            ipAddress: '10.0.0.1',
            region: 'us-east-1',
            serverClientCertFile: __DIR__ . '/../../../AbstractUnitTestCase.php',
            serverClientKeyFile: __DIR__ . '/../../../AbstractSymfonyTestCase.php',
            sdkOptions: [
                '--log-level' => 'warn',
                '--region' => 'some-region-to-override',
            ]
        );

        $result = $sut->build();

        self::assertSame(
            [
                '--log-level' => 'warn',
                '--region' => 'us-east-1',
                '-a' => '10.0.0.1',
                '--hsm-ca-cert' => __FILE__,
                '--server-client-cert-file' => __DIR__ . '/../../../AbstractUnitTestCase.php',
                '--server-client-key-file' => __DIR__ . '/../../../AbstractSymfonyTestCase.php',
                '--disable-key-availability-check' => true,
            ],
            $result
        );
    }

    public function testBuildSucceedsWithDefaultOptions(): void
    {
        $sut = new AwsCloudHsmSdkOptionsBuilder(caCertFile: __FILE__, clusterId: 'some-cluster-id');

        $result = $sut->build();

        self::assertSame(
            [
                '--cluster-id' => 'some-cluster-id',
                '--hsm-ca-cert' => __FILE__,
                '--region' => 'ap-southeast-2',
                '--disable-key-availability-check' => false,
            ],
            $result
        );
    }

    /**
     * @param array<string, string> $arguments
     */
    #[DataProvider('provideInvalidConfigurationData')]
    public function testBuildThrowsOnInvalidConfiguration(array $arguments, string $expectedMessage): void
    {
        $sut = new AwsCloudHsmSdkOptionsBuilder(...$arguments);

        $this->expectException(AwsCloudHsmInvalidConfigurationException::class);
        $this->expectExceptionMessage($expectedMessage);

        $sut->build();
    }
}
