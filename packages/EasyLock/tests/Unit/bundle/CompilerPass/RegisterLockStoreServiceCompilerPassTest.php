<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Bundle\CompilerPass;

use EonX\EasyLock\Bundle\CompilerPass\RegisterLockStoreServiceCompilerPass;
use EonX\EasyLock\Bundle\Enum\ConfigServiceId;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Lock\Store\FlockStore;

final class RegisterLockStoreServiceCompilerPassTest extends AbstractUnitTestCase
{
    public function testProcessRegistersFlockStoreWhenConnectionParameterIsNotSet(): void
    {
        $container = new ContainerBuilder();

        new RegisterLockStoreServiceCompilerPass()
            ->process($container);

        self::assertInstanceOf(FlockStore::class, $container->get(ConfigServiceId::Store->value));
    }
}
