<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Unit\AwsCloudHsm\Configurator;

use EonX\EasyEncryption\AwsCloudHsm\Builder\AwsCloudHsmSdkOptionsBuilder;
use EonX\EasyEncryption\AwsCloudHsm\Configurator\AwsCloudHsmSdkConfigurator;
use EonX\EasyEncryption\AwsCloudHsm\Exception\AwsCloudHsmCouldNotConfigureSdkException;
use EonX\EasyEncryption\AwsCloudHsm\Exception\AwsCloudHsmInvalidConfigurationException;
use EonX\EasyEncryption\Tests\Fixture\Autoloader\HidingAutoloader;
use EonX\EasyEncryption\Tests\Fixture\Sandbox\CloudHsmSandbox;
use EonX\EasyEncryption\Tests\Fixture\Server\AwsServer;
use EonX\EasyEncryption\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[RunTestsInSeparateProcesses]
final class AwsCloudHsmSdkConfiguratorTest extends AbstractUnitTestCase
{
    private AwsServer $awsServer;

    private CloudHsmSandbox $sandbox;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sandbox = new CloudHsmSandbox();
        $this->sandbox->loadConfigurator();
        $this->awsServer = new AwsServer($this->sandbox->getDirectory());
    }

    protected function tearDown(): void
    {
        $this->awsServer->stop();
        $this->sandbox->remove();

        parent::tearDown();
    }

    /**
     * @see testConfigureThrowsOnUnexpectedCluster
     */
    public static function provideUnexpectedClusterData(): iterable
    {
        yield 'no cluster' => [
            'response' => '{"Clusters": []}',
            'expectedMessage' => 'No CloudHSM cluster found for the cluster ID "cluster-abcdefghijk"',
        ];

        yield 'no HSMs' => [
            'response' => '{"Clusters": [{"State": "ACTIVE"}]}',
            'expectedMessage' => 'No HSMs found for the cluster ID "cluster-abcdefghijk"',
        ];

        yield 'HSM without ENI IP' => [
            'response' => '{"Clusters": [{"Hsms": [{"HsmId": "hsm-1"}]}]}',
            'expectedMessage' => 'No ENI IP found for the HSM',
        ];
    }

    public function testConfigureSucceedsWithClusterId(): void
    {
        $this->awsServer->start();
        $this->awsServer->respond(
            'cloudhsm',
            200,
            '{"Clusters": [{"Hsms": [{"EniIp": "10.0.0.1"}, {"EniIp": "10.0.0.2"}]}]}'
        );
        $sut = new AwsCloudHsmSdkConfigurator(
            new AwsCloudHsmSdkOptionsBuilder($this->sandbox->getCaCertFile(), clusterId: 'cluster-abcdefghijk'),
            useConfigureTool: false,
            serverPort: 2225
        );

        $sut->configure();

        self::assertSame(
            [
                'hsm_ca_file' => $this->sandbox->getCaCertFile(),
                'options' => [
                    'disable_key_availability_check' => false,
                ],
                'cluster_id' => 'cluster-abcdefghijk',
                'servers' => [
                    [
                        'enable' => true,
                        'hostname' => '10.0.0.1',
                        'port' => 2225,
                    ],
                    [
                        'enable' => true,
                        'hostname' => '10.0.0.2',
                        'port' => 2225,
                    ],
                ],
            ],
            $this->sandbox->getSdkConfig()['clusters'][0]['cluster']
        );
        self::assertStringContainsString(
            'Credential=some-env-key-id/',
            $this->awsServer->getRequest('cloudhsm')['authorization']
        );
    }

    public function testConfigureSucceedsWithClusterIdAndRoleArn(): void
    {
        $this->awsServer->start();
        $this->awsServer->respondWithAssumedRole();
        $this->awsServer->respond(
            'cloudhsm',
            200,
            '{"Clusters": [{"Hsms": [{"EniIp": "10.0.0.1"}]}]}'
        );
        $sut = new AwsCloudHsmSdkConfigurator(
            awsCloudHsmSdkOptionsBuilder: new AwsCloudHsmSdkOptionsBuilder(
                $this->sandbox->getCaCertFile(),
                clusterId: 'cluster-abcdefghijk',
                region: 'us-east-1'
            ),
            roleArn: 'arn:aws:iam::123456789012:role/some-role',
            useConfigureTool: false
        );

        $sut->configure();

        $stsRequest = $this->awsServer->getRequest('sts');
        \parse_str($stsRequest['body'], $stsParameters);
        self::assertSame('AssumeRole', $stsParameters['Action']);
        self::assertSame('900', $stsParameters['DurationSeconds']);
        self::assertSame('arn:aws:iam::123456789012:role/some-role', $stsParameters['RoleArn']);
        self::assertSame('easy-encryption-cloud-hsm-access', $stsParameters['RoleSessionName']);
        self::assertMatchesRegularExpression(
            '#Credential=some-profile-key-id/\d+/us-east-1/sts/#',
            $stsRequest['authorization']
        );
        self::assertMatchesRegularExpression(
            '#Credential=some-role-key-id/\d+/us-east-1/cloudhsm/#',
            $this->awsServer->getRequest('cloudhsm')['authorization']
        );
        self::assertSame(
            '10.0.0.1',
            $this->sandbox->getSdkConfig()['clusters'][0]['cluster']['servers'][0]['hostname']
        );
    }

    public function testConfigureSucceedsWithConfigureTool(): void
    {
        $argumentsFile = $this->sandbox->getDirectory() . '/arguments';
        $this->sandbox->installConfigureTool(\sprintf('printf "%%s\n" "$@" > %s', $argumentsFile));
        $sut = new AwsCloudHsmSdkConfigurator(
            new AwsCloudHsmSdkOptionsBuilder(
                $this->sandbox->getCaCertFile(),
                ipAddress: '10.0.0.1',
                sdkOptions: [
                    '--some-flag' => false,
                    '--log-level' => 'warn',
                ]
            )
        );

        $sut->configure();

        self::assertSame(
            [
                '--log-level',
                'warn',
                '-a',
                '10.0.0.1',
                '--hsm-ca-cert',
                $this->sandbox->getCaCertFile(),
                '--region',
                'ap-southeast-2',
            ],
            \file($argumentsFile, \FILE_IGNORE_NEW_LINES)
        );
    }

    public function testConfigureSucceedsWithCustomOptions(): void
    {
        $sut = new AwsCloudHsmSdkConfigurator(
            new AwsCloudHsmSdkOptionsBuilder(
                $this->sandbox->getCaCertFile(),
                disableKeyAvailabilityCheck: true,
                ipAddress: '10.0.0.1',
                serverClientCertFile: $this->sandbox->getClientCertFile(),
                serverClientKeyFile: $this->sandbox->getClientKeyFile(),
                sdkOptions: [
                    '--log-file' => '/some-log-file',
                    '--log-level' => 'warn',
                    '--log-rotation' => 'weekly',
                    '--log-type' => 'term',
                ]
            ),
            useConfigureTool: false,
            clusterType: 'hsm2m',
            serverPort: 2225
        );

        $sut->configure();

        self::assertSame(
            [
                'clusters' => [
                    [
                        'cluster' => [
                            'hsm_ca_file' => $this->sandbox->getCaCertFile(),
                            'options' => [
                                'disable_key_availability_check' => true,
                            ],
                            'client_cert_path' => $this->sandbox->getClientCertFile(),
                            'client_key_path' => $this->sandbox->getClientKeyFile(),
                            'servers' => [
                                [
                                    'enable' => true,
                                    'hostname' => '10.0.0.1',
                                    'port' => 2225,
                                ],
                            ],
                        ],
                        'type' => 'hsm2m',
                    ],
                ],
                'logging' => [
                    'log_file' => '/some-log-file',
                    'log_interval' => 'weekly',
                    'log_level' => 'warn',
                    'log_type' => 'term',
                ],
            ],
            $this->sandbox->getSdkConfig()
        );
    }

    public function testConfigureSucceedsWithSeveralIpAddressesAndDefaultOptions(): void
    {
        $sut = new AwsCloudHsmSdkConfigurator(
            new AwsCloudHsmSdkOptionsBuilder($this->sandbox->getCaCertFile(), ipAddress: '10.0.0.1 10.0.0.2'),
            useConfigureTool: false
        );

        $sut->configure();

        self::assertSame(
            [
                'clusters' => [
                    [
                        'cluster' => [
                            'hsm_ca_file' => $this->sandbox->getCaCertFile(),
                            'options' => [
                                'disable_key_availability_check' => false,
                            ],
                            'servers' => [
                                [
                                    'enable' => true,
                                    'hostname' => '10.0.0.1',
                                    'port' => 2223,
                                ],
                                [
                                    'enable' => true,
                                    'hostname' => '10.0.0.2',
                                    'port' => 2223,
                                ],
                            ],
                        ],
                        'type' => 'hsm1',
                    ],
                ],
                'logging' => [
                    'log_file' => $this->sandbox->getDirectory() . '/run/cloudhsm-pkcs11.log',
                    'log_interval' => 'daily',
                    'log_level' => 'info',
                    'log_type' => 'file',
                ],
            ],
            $this->sandbox->getSdkConfig()
        );
    }

    #[DataProvider('provideUnexpectedClusterData')]
    public function testConfigureThrowsOnUnexpectedCluster(string $response, string $expectedMessage): void
    {
        $this->awsServer->start();
        $this->awsServer->respond('cloudhsm', 200, $response);
        $sut = new AwsCloudHsmSdkConfigurator(
            new AwsCloudHsmSdkOptionsBuilder($this->sandbox->getCaCertFile(), clusterId: 'cluster-abcdefghijk'),
            useConfigureTool: false
        );

        $this->expectException(AwsCloudHsmCouldNotConfigureSdkException::class);
        $this->expectExceptionMessage($expectedMessage);

        $sut->configure();
    }

    public function testConfigureThrowsWhenAssumeRoleFails(): void
    {
        $this->awsServer->start();
        $this->awsServer->respond(
            'sts',
            403,
            '<ErrorResponse><Error><Code>AccessDenied</Code><Message>Some STS error</Message></Error></ErrorResponse>'
        );
        $sut = new AwsCloudHsmSdkConfigurator(
            awsCloudHsmSdkOptionsBuilder: new AwsCloudHsmSdkOptionsBuilder(
                $this->sandbox->getCaCertFile(),
                clusterId: 'cluster-abcdefghijk'
            ),
            roleArn: 'arn:aws:iam::123456789012:role/some-role',
            useConfigureTool: false
        );

        $this->expectException(AwsCloudHsmCouldNotConfigureSdkException::class);
        $this->expectExceptionMessage('Some STS error');

        $sut->configure();
    }

    public function testConfigureThrowsWhenAwsSdkIsNotInstalled(): void
    {
        HidingAutoloader::hide('Aws\\');
        $sut = new AwsCloudHsmSdkConfigurator(
            new AwsCloudHsmSdkOptionsBuilder($this->sandbox->getCaCertFile(), clusterId: 'cluster-abcdefghijk'),
            useConfigureTool: false
        );

        $this->expectException(AwsCloudHsmInvalidConfigurationException::class);
        $this->expectExceptionMessage(
            'The "aws/aws-sdk-php" package is required to configure CloudHSM without using configure-pkcs11 tool.'
        );

        $sut->configure();
    }

    public function testConfigureThrowsWhenConfigureToolCannotStart(): void
    {
        $sut = new AwsCloudHsmSdkConfigurator(
            new AwsCloudHsmSdkOptionsBuilder($this->sandbox->getCaCertFile(), ipAddress: "10.0.0.1\0")
        );

        $this->expectException(AwsCloudHsmCouldNotConfigureSdkException::class);
        $this->expectExceptionMessage('null byte');

        $sut->configure();
    }

    public function testConfigureThrowsWhenConfigureToolFails(): void
    {
        $this->sandbox->installConfigureTool('printf some-output; printf some-error >&2; exit 1');
        $sut = new AwsCloudHsmSdkConfigurator(
            new AwsCloudHsmSdkOptionsBuilder($this->sandbox->getCaCertFile(), ipAddress: '10.0.0.1')
        );

        $this->expectException(AwsCloudHsmCouldNotConfigureSdkException::class);
        $this->expectExceptionMessage('Output: some-output. Error Output: some-error');

        $sut->configure();
    }

    public function testConfigureThrowsWhenDescribeClustersFails(): void
    {
        $this->awsServer->start();
        $this->awsServer->respond(
            'cloudhsm',
            400,
            '{"__type": "CloudHsmAccessDeniedException", "Message": "Some CloudHSM error"}'
        );
        $sut = new AwsCloudHsmSdkConfigurator(
            new AwsCloudHsmSdkOptionsBuilder($this->sandbox->getCaCertFile(), clusterId: 'cluster-abcdefghijk'),
            useConfigureTool: false
        );

        $this->expectException(AwsCloudHsmCouldNotConfigureSdkException::class);
        $this->expectExceptionMessage('Some CloudHSM error');

        $sut->configure();
    }
}
