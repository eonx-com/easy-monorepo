<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Doctrine\Factory;

use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\ParameterType;
use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyDoctrine\AwsRds\Middleware\AwsRdsMiddleware;
use EonX\EasyDoctrine\AwsRds\Resolver\AwsRdsConnectionParamsResolver;
use EonX\EasySwoole\Doctrine\Driver\DbalDriver;
use EonX\EasySwoole\Doctrine\Factory\CoroutineConnectionFactory;
use EonX\EasySwoole\Tests\Application\AbstractDatabaseServerTestCase;
use EonX\EasySwoole\Tests\Fixture\Runner\CoroutineRunner;
use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasySwoole\Tests\Stub\Middleware\MiddlewareStub;
use EonX\EasySwoole\Tests\Stub\Provider\AwsRdsAuthTokenProviderStub;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use Monolog\Handler\TestHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresMethod;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class CoroutineConnectionFactoryTest extends AbstractDatabaseServerTestCase
{
    use PrivatePropertyAccessTrait;

    private const string HEARTBEAT_SCRIPT = <<<'PHP'
        use Doctrine\Persistence\ManagerRegistry;
        use EonX\EasySwoole\Tests\Fixture\App\Kernel\ApplicationKernel;
        use OpenSwoole\Coroutine;
        use Symfony\Component\HttpFoundation\Request;
        use Symfony\Component\HttpFoundation\RequestStack;

        $kernel = new ApplicationKernel('coroutine_pdo', false);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        $container->get(RequestStack::class)->push(new Request(attributes: ['easy_swoole_enabled' => true]));

        Coroutine::create(static function () use ($container): void {
            $connection = $container->get(ManagerRegistry::class)->getConnection();
            $connection->getNativeConnection();
            $connection->close();
            echo 'Coroutine count: ' . iterator_count(Coroutine::list());
        });

        $exitWithoutShutdown();
        PHP;

    /**
     * @see testConnectionUsesDefaultHeartbeat
     */
    public static function provideHeartbeats(): iterable
    {
        yield 'heartbeat' => [
            'heartbeat' => 'true',
            'expectedCoroutineCount' => 2,
        ];

        yield 'no heartbeat' => [
            'heartbeat' => 'false',
            'expectedCoroutineCount' => 1,
        ];
    }

    /**
     * @see testItResolvesAwsRdsParamsOnce
     */
    public static function provideResolvers(): iterable
    {
        yield 'resolver in the factory and in the middleware' => [true];

        yield 'resolver only in the middleware' => [false];
    }

    public function testConnectionReusesClientFromPool(): void
    {
        self::bootKernel(['environment' => 'coroutine_pdo']);
        self::getService(RequestStack::class)->push(self::createEasySwooleRequest('/some-text'));
        /** @var \Doctrine\DBAL\Connection $connection */
        $connection = self::getService(ManagerRegistry::class)->getConnection();

        $result = CoroutineRunner::run(static function () use ($connection): array {
            $nativeConnection = $connection->getNativeConnection();
            $connection->close();
            $result = [
                'isSameClient' => $connection->getNativeConnection() === $nativeConnection,
                'value' => $connection->fetchOne('SELECT 5'),
            ];
            $connection->close();

            return $result;
        });

        self::assertSame(['isSameClient' => true, 'value' => 5], $result);
        /** @var \EonX\EasySwoole\Doctrine\Pool\PdoClientPool $pool */
        $pool = $_SERVER['coroutine_pdo_pool_default'];
        self::assertSame(2, self::getPrivatePropertyValue($pool, 'size'));
        self::assertSame(30.0, self::getPrivatePropertyValue($pool, 'maxIdleTime'));
        /** @var \Monolog\Handler\TestHandler $handler */
        $handler = self::getService('app.test_handler');
        self::assertTrue($handler->hasDebug('Making new Coroutine PDO Client'));
    }

    public function testConnectionUsesConfiguration(): void
    {
        self::bootKernel(['environment' => 'coroutine_pdo']);

        /** @var \Doctrine\DBAL\Connection $result */
        $result = self::getService(ManagerRegistry::class)->getConnection();

        self::assertSame(5, $result->fetchOne('SELECT 5'));
        self::assertSame('string', $result->getDatabasePlatform()->getDoctrineTypeMapping('some_type'));
        self::assertSame('integer', $result->getDatabasePlatform()->getDoctrineTypeMapping('other_type'));
        self::assertArrayNotHasKey('coroutine_pdo_pool_default', $_SERVER);
    }

    public function testConnectionUsesConnectionParamsResolver(): void
    {
        self::bootKernel(['environment' => 'coroutine_pdo_aws_rds']);
        self::getService(RequestStack::class)->push(self::createEasySwooleRequest('/some-text'));
        /** @var \Doctrine\DBAL\Connection $connection */
        $connection = self::getService(ManagerRegistry::class)->getConnection();

        $result = CoroutineRunner::run(static function () use ($connection): mixed {
            $result = $connection->fetchOne('SELECT 5');
            $connection->close();

            return $result;
        });

        self::assertSame(5, $result);
    }

    #[DataProvider('provideHeartbeats')]
    public function testConnectionUsesDefaultHeartbeat(string $heartbeat, int $expectedCoroutineCount): void
    {
        $output = ScriptRunner::run(self::HEARTBEAT_SCRIPT, [
            'EASY_SWOOLE_TEST_DATABASE_PORT' => (string) $this->databaseServer?->getPort(),
            'EASY_SWOOLE_TEST_HEARTBEAT' => $heartbeat,
        ]);

        self::assertSame(\sprintf('Coroutine count: %d', $expectedCoroutineCount), $output);
    }

    #[RequiresMethod(ParameterType::class, 'cases')]
    public function testItAppliesMiddlewareAfterSkippedOne(): void
    {
        self::bootKernel(['environment' => 'mysql']);
        /** @var \Doctrine\Bundle\DoctrineBundle\ConnectionFactory $connectionFactory */
        $connectionFactory = self::getService('doctrine.dbal.connection_factory');
        $resolver = new AwsRdsConnectionParamsResolver();
        $middleware = new MiddlewareStub();
        $configuration = new Configuration()
            ->setMiddlewares([new AwsRdsMiddleware($resolver), $middleware]);
        $sut = new CoroutineConnectionFactory(new RequestStack(), $connectionFactory, 1, false, 60, $resolver);

        $sut->createConnection(['driver' => 'pdo_mysql', 'serverVersion' => '8.4.5'], $configuration);

        self::assertInstanceOf(DbalDriver::class, $middleware->getWrappedDriver());
    }

    #[DataProvider('provideResolvers')]
    #[RequiresMethod(ParameterType::class, 'cases')]
    public function testItResolvesAwsRdsParamsOnce(bool $isResolverInFactory): void
    {
        self::bootKernel(['environment' => 'mysql']);
        /** @var \Doctrine\Bundle\DoctrineBundle\ConnectionFactory $connectionFactory */
        $connectionFactory = self::getService('doctrine.dbal.connection_factory');
        $handler = new TestHandler();
        $resolver = new AwsRdsConnectionParamsResolver(new AwsRdsAuthTokenProviderStub($handler));
        $configuration = new Configuration()
            ->setMiddlewares([new AwsRdsMiddleware($resolver)]);
        $sut = new CoroutineConnectionFactory(
            new RequestStack([new Request(attributes: ['easy_swoole_enabled' => true])]),
            $connectionFactory,
            1,
            false,
            60,
            $isResolverInFactory ? $resolver : null
        );
        $connection = $sut->createConnection([
            'dbname' => 'some_database',
            'driver' => 'pdo_mysql',
            'host' => '127.0.0.1',
            'password' => 'some-password',
            'port' => $this->databaseServer?->getPort(),
            'serverVersion' => '8.4.5',
            'user' => 'aws-user',
        ], $configuration);

        $result = CoroutineRunner::run(static function () use ($connection): mixed {
            $result = $connection->fetchOne('SELECT 5');
            $connection->close();

            return $result;
        });

        self::assertSame(5, $result);
        self::assertCount(1, $handler->getRecords());
    }
}
