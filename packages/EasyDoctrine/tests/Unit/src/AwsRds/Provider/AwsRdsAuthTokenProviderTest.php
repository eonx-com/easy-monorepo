<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\AwsRds\Provider;

use Aws\Credentials\Credentials;
use EonX\EasyDoctrine\AwsRds\Enum\AwsRdsOption;
use EonX\EasyDoctrine\AwsRds\Provider\AwsRdsAuthTokenCredentialsProvider;
use EonX\EasyDoctrine\AwsRds\Provider\AwsRdsAuthTokenCredentialsProviderInterface;
use EonX\EasyDoctrine\AwsRds\Provider\AwsRdsAuthTokenProvider;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;

#[WithEnvironmentVariable('AWS_ACCESS_KEY_ID', 'some-access-key-id')]
#[WithEnvironmentVariable('AWS_SECRET_ACCESS_KEY', 'some-secret-access-key')]
final class AwsRdsAuthTokenProviderTest extends AbstractUnitTestCase
{
    private const array PARAMS = [
        'host' => 'some-host',
        'port' => 5432,
        'user' => 'some-user',
    ];

    /**
     * @see testProvideGeneratesNewTokenForOtherConnectionParams
     */
    public static function provideOtherConnectionParamsData(): iterable
    {
        yield 'Another host' => [
            'params' => ['host' => 'some-other-host'],
        ];

        yield 'Another port' => [
            'params' => ['port' => 3306],
        ];

        yield 'Another user' => [
            'params' => ['user' => 'some-other-user'],
        ];

        yield 'Another region' => [
            'params' => [
                'driverOptions' => [
                    AwsRdsOption::Region->value => 'us-west-2',
                ],
            ],
        ];
    }

    #[DataProvider('provideOtherConnectionParamsData')]
    public function testProvideGeneratesNewTokenForOtherConnectionParams(array $params): void
    {
        $provider = self::createProvider();
        $token = $provider->provide(self::PARAMS);

        $result = $provider->provide([...self::PARAMS, ...$params]);

        self::assertNotSame($token, $result);
    }

    public function testProvideGeneratesNewTokenWhenCachedTokenExpires(): void
    {
        $clock = new MockClock();
        $logHandler = new TestHandler();
        $provider = self::createProvider(new Logger('some-channel', [$logHandler]), $clock);
        $provider->provide(self::PARAMS);

        $clock->sleep(269);
        $provider->provide(self::PARAMS);
        $recordCountBeforeExpiration = \count($logHandler->getRecords());
        $clock->sleep(2);
        $provider->provide(self::PARAMS);

        self::assertSame(2, $recordCountBeforeExpiration);
        self::assertCount(4, $logHandler->getRecords());
    }

    public function testProvideLogsTokenGenerationOnce(): void
    {
        $logHandler = new TestHandler();
        $provider = self::createProvider(new Logger('some-channel', [$logHandler]));

        $provider->provide(self::PARAMS);
        $provider->provide(self::PARAMS);

        $records = $logHandler->getRecords();
        self::assertCount(2, $records);
        self::assertSame('Generating a new AWS RDS IAM auth token', $records[0]->message);
        self::assertSame(['expiresAfter' => 270], $records[0]->context);
        self::assertSame('The new AWS RDS IAM auth token has been generated', $records[1]->message);
    }

    public function testProvidePassesRegionAndParamsToCredentialsProvider(): void
    {
        $credentialsProvider = new class implements AwsRdsAuthTokenCredentialsProviderInterface {
            private array $calls = [];

            public function getCalls(): array
            {
                return $this->calls;
            }

            public function provide(string $awsRegion, array $params): Credentials
            {
                $this->calls[] = [$awsRegion, $params];

                return new Credentials('some-access-key-id', 'some-secret-access-key');
            }
        };
        $provider = new AwsRdsAuthTokenProvider('us-east-1', 5, $credentialsProvider, new ArrayAdapter());
        $params = [
            ...self::PARAMS,
            'driverOptions' => [
                AwsRdsOption::Region->value => 'us-west-2',
            ],
        ];

        $provider->provide($params);

        self::assertSame([['us-west-2', $params]], $credentialsProvider->getCalls());
    }

    public function testProvideReturnsSignedToken(): void
    {
        $provider = self::createProvider();

        $result = $provider->provide(self::PARAMS);

        [$endpoint, $query] = \explode('/?', $result, 2);
        \parse_str($query, $queryParams);
        self::assertSame('some-host:5432', $endpoint);
        self::assertSame('connect', $queryParams['Action']);
        self::assertSame('some-user', $queryParams['DBUser']);
        self::assertSame('300', $queryParams['X-Amz-Expires']);
        self::assertIsString($queryParams['X-Amz-Credential']);
        self::assertStringStartsWith('some-access-key-id/', $queryParams['X-Amz-Credential']);
        self::assertStringEndsWith('/us-east-1/rds-db/aws4_request', $queryParams['X-Amz-Credential']);
    }

    public function testProvideUsesRegionFromDriverOptions(): void
    {
        $provider = self::createProvider();

        $result = $provider->provide([
            ...self::PARAMS,
            'driverOptions' => [
                AwsRdsOption::Region->value => 'us-west-2',
            ],
        ]);

        self::assertStringContainsString('%2Fus-west-2%2Frds-db%2F', $result);
    }

    private static function createProvider(
        ?LoggerInterface $logger = null,
        ?ClockInterface $clock = null,
    ): AwsRdsAuthTokenProvider {
        return new AwsRdsAuthTokenProvider(
            'us-east-1',
            5,
            new AwsRdsAuthTokenCredentialsProvider(),
            new ArrayAdapter(clock: $clock),
            $logger
        );
    }
}
