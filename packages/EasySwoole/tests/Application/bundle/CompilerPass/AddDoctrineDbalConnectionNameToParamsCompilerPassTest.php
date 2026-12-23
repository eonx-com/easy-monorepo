<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Bundle\CompilerPass;

use Doctrine\Persistence\ManagerRegistry;
use EonX\EasySwoole\Tests\Application\AbstractDatabaseServerTestCase;

final class AddDoctrineDbalConnectionNameToParamsCompilerPassTest extends AbstractDatabaseServerTestCase
{
    private const string POOL_NAME_OPTION = 'easy_swoole.doctrine.coroutine_pdo.pool_name';

    public function testItSetsPoolNames(): void
    {
        self::bootKernel(['environment' => 'coroutine_pdo']);
        /** @var array<string, \Doctrine\DBAL\Connection> $connections */
        $connections = self::getService(ManagerRegistry::class)->getConnections();

        $params = $connections['default']->getParams();
        $replicatedParams = $connections['replicated']->getParams();

        self::assertSame('default', $params['driverOptions'][self::POOL_NAME_OPTION] ?? null);
        self::assertSame('replicated', $replicatedParams['primary']['driverOptions'][self::POOL_NAME_OPTION] ?? null);
        self::assertSame(
            'replicated_replica_first',
            $replicatedParams['replica']['first']['driverOptions'][self::POOL_NAME_OPTION] ?? null
        );
        self::assertArrayNotHasKey(self::POOL_NAME_OPTION, $replicatedParams['driverOptions'] ?? []);
    }
}
