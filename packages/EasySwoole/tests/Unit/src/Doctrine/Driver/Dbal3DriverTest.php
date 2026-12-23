<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Doctrine\Driver;

use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver\API\MySQL\ExceptionConverter;
use Doctrine\DBAL\Driver\PDO\MySQL\Driver as MySqlDriver;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\MySQLSchemaManager;
use EonX\EasyDoctrine\AwsRds\Resolver\AwsRdsConnectionParamsResolver;
use EonX\EasySwoole\Doctrine\Driver\Dbal3Driver;
use EonX\EasySwoole\Doctrine\Driver\DbalDriver;
use EonX\EasySwoole\Doctrine\Enum\CoroutinePdoDriverOption;
use EonX\EasySwoole\Tests\Fixture\Runner\CoroutineRunner;
use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasySwoole\Tests\Stub\Provider\AwsRdsAuthTokenProviderStub;
use EonX\EasySwoole\Tests\Unit\AbstractDbal3TestCase;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class Dbal3DriverTest extends AbstractDbal3TestCase
{
    use PrivatePropertyAccessTrait;

    private const string HEARTBEAT_SCRIPT = <<<'PHP'
        use Doctrine\DBAL\Driver\PDO\MySQL\Driver;
        use EonX\EasySwoole\Doctrine\Driver\Dbal3Driver;
        use OpenSwoole\Coroutine;
        use Symfony\Component\HttpFoundation\Request;
        use Symfony\Component\HttpFoundation\RequestStack;

        if (getenv('DBAL3_FILENAME') !== '') {
            require getenv('DBAL3_FILENAME');
        }

        Coroutine::create(static function (): void {
            $requestStack = new RequestStack([new Request(attributes: ['easy_swoole_enabled' => true])]);
            (new Dbal3Driver(new Driver(), 1, getenv('HEARTBEAT') === '1', 60, $requestStack))->connect([]);
            echo 'Coroutine count: ' . iterator_count(Coroutine::list());
        });

        $exitWithoutShutdown();
        PHP;

    /**
     * @see testConnectUsesDefaultHeartbeat
     */
    public static function provideHeartbeats(): iterable
    {
        yield 'heartbeat' => [
            'heartbeat' => '1',
            'expectedCoroutineCount' => 2,
        ];

        yield 'no heartbeat' => [
            'heartbeat' => '',
            'expectedCoroutineCount' => 1,
        ];
    }

    #[RunInSeparateProcess]
    public function testConnectReusesPoolWithDriverOptions(): void
    {
        self::loadDbal3();
        $handler = new TestHandler();
        $sut = new Dbal3Driver(
            new MySqlDriver(),
            10,
            true,
            60,
            new RequestStack([new Request(attributes: ['easy_swoole_enabled' => true])]),
            logger: new Logger('test', [$handler])
        );

        $isSameClient = CoroutineRunner::run(static function () use ($sut): bool {
            $params = self::getConnectionParams();
            $params['driverOptions'] = [
                CoroutinePdoDriverOption::PoolHeartbeat->value => false,
                CoroutinePdoDriverOption::PoolMaxIdleTime->value => 5.0,
                CoroutinePdoDriverOption::PoolName->value => 'some_pool',
                CoroutinePdoDriverOption::PoolSize->value => 1,
            ];
            $nativeConnection = $sut->connect($params)
                ->getNativeConnection();

            return $sut->connect($params)
                ->getNativeConnection() === $nativeConnection;
        });

        self::assertTrue($isSameClient);
        /** @var \EonX\EasySwoole\Doctrine\Pool\PdoClientPool $pool */
        $pool = $_SERVER['coroutine_pdo_pool_some_pool'];
        self::assertSame(1, self::getPrivatePropertyValue($pool, 'size'));
        self::assertSame(5.0, self::getPrivatePropertyValue($pool, 'maxIdleTime'));
        self::assertSame([
            'Coroutine PDO Pool "coroutine_pdo_pool_some_pool" not found, instantiating new one',
            'Making new Coroutine PDO Client',
        ], \array_column($handler->getRecords(), 'message'));
    }

    #[RunInSeparateProcess]
    public function testConnectUsesDecoratedDriverWithoutEasySwoole(): void
    {
        self::loadDbal3();
        $sut = new Dbal3Driver(
            new MySqlDriver(),
            10,
            false,
            60,
            new RequestStack(),
            new AwsRdsConnectionParamsResolver(new AwsRdsAuthTokenProviderStub())
        );

        $result = $sut->connect([...self::getConnectionParams(), 'user' => 'aws-user']);

        self::assertSame(1, $result->query('SELECT 1')->fetchOne());
    }

    #[DataProvider('provideHeartbeats')]
    public function testConnectUsesDefaultHeartbeat(string $heartbeat, int $expectedCoroutineCount): void
    {
        $output = ScriptRunner::run(self::HEARTBEAT_SCRIPT, [
            'DBAL3_FILENAME' => self::isDbal3Installed() ? '' : self::DBAL3_FILENAME,
            'HEARTBEAT' => $heartbeat,
        ]);

        self::assertSame(\sprintf('Coroutine count: %d', $expectedCoroutineCount), $output);
    }

    #[RunInSeparateProcess]
    public function testItDelegatesToDecoratedDriver(): void
    {
        self::loadDbal3();
        $driver = new MySqlDriver();
        $sut = new Dbal3Driver($driver, 10, false, 60, new RequestStack());

        $platform = $sut->getDatabasePlatform();
        $schemaManager = $sut->getSchemaManager(new Connection([], $driver, new Configuration()), $platform);

        self::assertInstanceOf(AbstractMySQLPlatform::class, $platform);
        self::assertInstanceOf(MySQLSchemaManager::class, $schemaManager);
        self::assertInstanceOf(ExceptionConverter::class, $sut->getExceptionConverter());
    }

    #[RunInSeparateProcess]
    public function testItReplacesDbalDriver(): void
    {
        self::loadDbal3();

        $driver = new DbalDriver(new MySqlDriver(), 10, false, 60, new RequestStack());

        self::assertSame(Dbal3Driver::class, $driver::class);
    }
}
