<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Bundle\CompilerPass;

use Doctrine\DBAL\Connection;
use EonX\EasySwoole\Bundle\CompilerPass\AddDoctrineDbalConnectionNameToParamsCompilerPass;
use EonX\EasySwoole\Doctrine\Factory\CoroutineConnectionFactory;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

final class AddDoctrineDbalConnectionNameToParamsCompilerPassTest extends AbstractUnitTestCase
{
    public function testItKeepsConfiguredPoolNameAndUnknownReplica(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(
            CoroutineConnectionFactory::class,
            new Definition(CoroutineConnectionFactory::class)
        );
        $params = [
            'primary' => [
                'driverOptions' => [
                    'easy_swoole.doctrine.coroutine_pdo.pool_name' => 'some_pool',
                ],
            ],
            'replica' => [
                'first' => '%some_replica_params%',
                'second' => [],
            ],
        ];
        $container->setDefinition(
            'doctrine.dbal.default_connection',
            new Definition(Connection::class, [$params])
        );

        new AddDoctrineDbalConnectionNameToParamsCompilerPass()
            ->process($container);

        $params['replica']['second']['driverOptions'] = [
            'easy_swoole.doctrine.coroutine_pdo.pool_name' => 'default_replica_second',
        ];
        self::assertSame($params, $container->getDefinition('doctrine.dbal.default_connection')->getArgument(0));
    }
}
