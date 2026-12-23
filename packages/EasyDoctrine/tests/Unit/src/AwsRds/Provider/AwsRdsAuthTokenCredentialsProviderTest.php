<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\AwsRds\Provider;

use Aws\Credentials\AssumeRoleCredentialProvider;
use Aws\Sts\StsClient;
use EonX\EasyDoctrine\AwsRds\Enum\AwsRdsOption;
use EonX\EasyDoctrine\AwsRds\Provider\AwsRdsAuthTokenCredentialsProvider;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;

final class AwsRdsAuthTokenCredentialsProviderTest extends AbstractUnitTestCase
{
    /**
     * @see testProvideReturnsAssumeRoleProvider
     */
    public static function provideAssumeRoleData(): iterable
    {
        yield 'Role ARN only' => [
            'provider' => new AwsRdsAuthTokenCredentialsProvider('some-role-arn'),
            'params' => [],
            'expectedAssumeRoleParams' => [
                'DurationSeconds' => 900,
                'RoleArn' => 'some-role-arn',
                'RoleSessionName' => '903036b741ccc4bc7196213b4cdf6df5',
            ],
            'expectedRegion' => 'eu-west-1',
        ];

        yield 'All values from config' => [
            'provider' => new AwsRdsAuthTokenCredentialsProvider(
                'some-role-arn',
                '1200',
                'us-east-1',
                'some-session-name'
            ),
            'params' => [],
            'expectedAssumeRoleParams' => [
                'DurationSeconds' => 1200,
                'RoleArn' => 'some-role-arn',
                'RoleSessionName' => 'some-session-name',
            ],
            'expectedRegion' => 'us-east-1',
        ];

        yield 'Driver options override config' => [
            'provider' => new AwsRdsAuthTokenCredentialsProvider(
                'some-role-arn',
                '1200',
                'us-east-1',
                'some-session-name'
            ),
            'params' => [
                'driverOptions' => [
                    AwsRdsOption::AssumeRoleArn->value => 'some-other-role-arn',
                    AwsRdsOption::AssumeRoleDurationSeconds->value => 1800,
                    AwsRdsOption::AssumeRoleRegion->value => 'us-west-2',
                    AwsRdsOption::AssumeRoleSessionName->value => 'some-other-session-name',
                ],
            ],
            'expectedAssumeRoleParams' => [
                'DurationSeconds' => 1800,
                'RoleArn' => 'some-other-role-arn',
                'RoleSessionName' => 'some-other-session-name',
            ],
            'expectedRegion' => 'us-west-2',
        ];
    }

    /**
     * @see testProvideReturnsDefaultProviderWithoutRoleArn
     */
    public static function provideMissingRoleArnData(): iterable
    {
        yield 'Null' => [
            'assumeRoleArn' => null,
        ];

        yield 'Empty string' => [
            'assumeRoleArn' => '',
        ];

        yield 'Not implemented' => [
            'assumeRoleArn' => '__not_implemented__',
        ];
    }

    public function testProvideLogsAssumeRoleParams(): void
    {
        $logHandler = new TestHandler();
        $provider = new AwsRdsAuthTokenCredentialsProvider(
            'some-role-arn',
            '1200',
            'us-east-1',
            'some-session-name',
            new Logger('some-channel', [$logHandler])
        );

        $provider->provide('eu-west-1', []);

        $records = $logHandler->getRecords();
        self::assertCount(1, $records);
        self::assertSame('Using AssumeRoleCredentialProvider for AWS RDS IAM auth', $records[0]->message);
        self::assertSame(
            [
                'durationSeconds' => 1200,
                'region' => 'us-east-1',
                'roleArn' => 'some-role-arn',
                'sessionName' => 'some-session-name',
            ],
            $records[0]->context
        );
    }

    #[DataProvider('provideAssumeRoleData')]
    public function testProvideReturnsAssumeRoleProvider(
        AwsRdsAuthTokenCredentialsProvider $provider,
        array $params,
        array $expectedAssumeRoleParams,
        string $expectedRegion,
    ): void {
        $result = $provider->provide('eu-west-1', $params);

        self::assertInstanceOf(AssumeRoleCredentialProvider::class, $result);
        self::assertSame($expectedAssumeRoleParams, self::getPrivatePropertyValue($result, 'assumeRoleParams'));
        $client = self::getPrivatePropertyValue($result, 'client');
        self::assertInstanceOf(StsClient::class, $client);
        self::assertSame($expectedRegion, $client->getRegion());
    }

    #[DataProvider('provideMissingRoleArnData')]
    #[WithEnvironmentVariable('AWS_ACCESS_KEY_ID', 'some-access-key-id')]
    #[WithEnvironmentVariable('AWS_SECRET_ACCESS_KEY', 'some-secret-access-key')]
    public function testProvideReturnsDefaultProviderWithoutRoleArn(?string $assumeRoleArn): void
    {
        $provider = new AwsRdsAuthTokenCredentialsProvider($assumeRoleArn);

        $result = $provider->provide('eu-west-1', []);

        self::assertIsCallable($result);
        /** @var \Aws\Credentials\Credentials $credentials */
        $credentials = $result()
            ->wait();
        self::assertSame('some-access-key-id', $credentials->getAccessKeyId());
        self::assertSame('some-secret-access-key', $credentials->getSecretKey());
    }
}
