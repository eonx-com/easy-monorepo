<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Doctrine\Driver;

use Doctrine\DBAL\Driver\API\MySQL\ExceptionConverter;
use Doctrine\DBAL\Driver\PDO\MySQL\Driver as MySqlDriver;
use Doctrine\DBAL\Driver\PDO\SQLite\Driver as SqliteDriver;
use Doctrine\DBAL\Platforms\MySQL84Platform;
use Doctrine\DBAL\ServerVersionProvider;
use EonX\EasyDoctrine\AwsRds\Resolver\AwsRdsConnectionParamsResolver;
use EonX\EasySwoole\Doctrine\Connection\DbalConnection;
use EonX\EasySwoole\Doctrine\Driver\DbalDriver;
use EonX\EasySwoole\Doctrine\Enum\CoroutinePdoDriverOption;
use EonX\EasySwoole\Tests\Fixture\Runner\CoroutineRunner;
use EonX\EasySwoole\Tests\Stub\Provider\AwsRdsAuthTokenProviderStub;
use EonX\EasySwoole\Tests\Unit\AbstractDatabaseServerTestCase;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresMethod;
use ReflectionClass;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class DbalDriverTest extends AbstractDatabaseServerTestCase
{
    use PrivatePropertyAccessTrait;

    private const string POOL_KEY = 'coroutine_pdo_pool_some_pool';

    protected function tearDown(): void
    {
        unset($_SERVER[self::POOL_KEY]);

        parent::tearDown();
    }

    /**
     * @see testConnectUsesDecoratedDriverWithoutEasySwoole
     */
    public static function provideRequestsWithoutEasySwoole(): iterable
    {
        yield 'no request' => [null];

        yield 'request without EasySwoole' => [new Request()];
    }

    public function testConnectReusesPoolWithDriverOptions(): void
    {
        $handler = new TestHandler();
        $sut = new DbalDriver(
            new MySqlDriver(),
            10,
            true,
            60,
            self::createEasySwooleRequestStack(),
            logger: new Logger('test', [$handler])
        );

        $result = CoroutineRunner::run(static function () use ($sut): array {
            $params = self::getConnectionParams();
            $params['driverOptions'] = [
                CoroutinePdoDriverOption::PoolHeartbeat->value => false,
                CoroutinePdoDriverOption::PoolMaxIdleTime->value => 5.0,
                CoroutinePdoDriverOption::PoolName->value => 'some_pool',
                CoroutinePdoDriverOption::PoolSize->value => 1,
                PDO::ATTR_CASE => PDO::CASE_UPPER,
            ];
            $firstConnection = $sut->connect($params);
            $nativeConnection = $firstConnection->getNativeConnection();
            $row = $firstConnection->query('SELECT 1 AS some_column')
                ->fetchAssociative();
            unset($firstConnection);
            $secondConnection = $sut->connect($params);

            return [
                'connectionClass' => $secondConnection::class,
                'isSameClient' => $secondConnection->getNativeConnection() === $nativeConnection,
                'row' => $row,
            ];
        });

        self::assertSame([
            'connectionClass' => new ReflectionClass(DbalConnection::class)->getName(),
            'isSameClient' => true,
            'row' => ['SOME_COLUMN' => 1],
        ], $result);
        /** @var \EonX\EasySwoole\Doctrine\Pool\PdoClientPool $pool */
        $pool = $_SERVER[self::POOL_KEY];
        self::assertSame(1, self::getPrivatePropertyValue($pool, 'size'));
        self::assertSame(5.0, self::getPrivatePropertyValue($pool, 'maxIdleTime'));
        $messages = \array_column($handler->getRecords(), 'message');
        self::assertSame([
            'Coroutine PDO Pool "coroutine_pdo_pool_some_pool" not found, instantiating new one',
            'Making new Coroutine PDO Client',
        ], $messages);
    }

    public function testConnectUsesDecoratedDriverWithResolvedParams(): void
    {
        $handler = new TestHandler();
        $sut = new DbalDriver(
            new SqliteDriver(),
            10,
            false,
            60,
            new RequestStack(),
            new AwsRdsConnectionParamsResolver(new AwsRdsAuthTokenProviderStub($handler))
        );

        $result = $sut->connect(['memory' => true, 'password' => 'some-password', 'user' => 'some-user']);

        self::assertSame(1, $result->query('SELECT 1')->fetchOne());
        self::assertTrue($handler->hasDebug('Token is provided for some-user'));
    }

    #[DataProvider('provideRequestsWithoutEasySwoole')]
    public function testConnectUsesDecoratedDriverWithoutEasySwoole(?Request $request): void
    {
        $sut = new DbalDriver(
            new SqliteDriver(),
            10,
            false,
            60,
            new RequestStack($request === null ? [] : [$request])
        );

        $result = $sut->connect(['memory' => true]);

        self::assertNotInstanceOf(DbalConnection::class, $result);
        self::assertSame(1, $result->query('SELECT 1')->fetchOne());
    }

    #[RequiresMethod(ServerVersionProvider::class, 'getServerVersion')]
    public function testItDelegatesToDecoratedDriver(): void
    {
        $sut = new DbalDriver(new MySqlDriver(), 10, false, 60, new RequestStack());

        $platform = $sut->getDatabasePlatform(new class implements ServerVersionProvider {
            public function getServerVersion(): string
            {
                return '8.4.5';
            }
        });

        self::assertInstanceOf(MySQL84Platform::class, $platform);
        self::assertInstanceOf(ExceptionConverter::class, $sut->getExceptionConverter());
    }

    private static function createEasySwooleRequestStack(): RequestStack
    {
        return new RequestStack([new Request(attributes: ['easy_swoole_enabled' => true])]);
    }
}
