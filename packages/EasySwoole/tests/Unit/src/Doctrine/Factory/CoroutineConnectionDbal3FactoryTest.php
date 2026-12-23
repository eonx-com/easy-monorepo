<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Doctrine\Factory;

use Doctrine\Bundle\DoctrineBundle\ConnectionFactory;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\Configuration;
use EonX\EasySwoole\Doctrine\Factory\CoroutineConnectionDbal3Factory;
use EonX\EasySwoole\Doctrine\Factory\CoroutineConnectionFactory;
use EonX\EasySwoole\Tests\Stub\Middleware\MiddlewareStub;
use EonX\EasySwoole\Tests\Unit\AbstractDbal3TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use ReflectionClass;
use Symfony\Component\HttpFoundation\RequestStack;

final class CoroutineConnectionDbal3FactoryTest extends AbstractDbal3TestCase
{
    #[RunInSeparateProcess]
    public function testItCreatesConnection(): void
    {
        self::loadDbal3();
        $middleware = new MiddlewareStub();
        $configuration = new Configuration()
            ->setMiddlewares([$middleware]);
        $eventManager = new EventManager();
        $sut = new CoroutineConnectionDbal3Factory(new RequestStack(), self::createConnectionFactory(), 10, false, 60);

        $result = $sut->createConnection([
            ...self::getConnectionParams(),
            'serverVersion' => '8.4.5',
        ], $configuration, $eventManager, ['some_type' => 'string']);

        self::assertSame('string', $result->getDatabasePlatform()->getDoctrineTypeMapping('some_type'));
        self::assertSame($configuration, $result->getConfiguration());
        self::assertSame($eventManager, $result->getEventManager());
        self::assertSame($middleware->getWrappedDriver(), $result->getDriver());
    }

    #[RunInSeparateProcess]
    public function testItReplacesCoroutineConnectionFactory(): void
    {
        self::loadDbal3();

        $factory = new CoroutineConnectionFactory(new RequestStack(), self::createConnectionFactory(), 10, false, 60);

        self::assertSame(CoroutineConnectionDbal3Factory::class, $factory::class);
    }

    private static function createConnectionFactory(): ConnectionFactory
    {
        // DoctrineBundle 2 requires this argument, and DoctrineBundle 3 does not accept it
        return new ReflectionClass(ConnectionFactory::class)->newInstance([]);
    }
}
