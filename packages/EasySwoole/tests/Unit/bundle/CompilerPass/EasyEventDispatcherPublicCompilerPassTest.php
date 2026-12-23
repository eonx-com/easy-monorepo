<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Bundle\CompilerPass;

use EonX\EasyEventDispatcher\Dispatcher\EventDispatcher;
use EonX\EasyEventDispatcher\Dispatcher\EventDispatcherInterface;
use EonX\EasySwoole\Bundle\CompilerPass\EasyEventDispatcherPublicCompilerPass;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class EasyEventDispatcherPublicCompilerPassTest extends AbstractUnitTestCase
{
    public function testItMakesAliasPublic(): void
    {
        $container = new ContainerBuilder();
        $container->register(EventDispatcher::class);
        $container->setAlias(EventDispatcherInterface::class, EventDispatcher::class)
            ->setPublic(false);

        new EasyEventDispatcherPublicCompilerPass()
            ->process($container);

        self::assertTrue($container->getAlias(EventDispatcherInterface::class)->isPublic());
        self::assertFalse($container->getDefinition(EventDispatcher::class)->isPublic());
    }

    public function testItMakesDefinitionPublic(): void
    {
        $container = new ContainerBuilder();
        $container->register(EventDispatcherInterface::class, EventDispatcher::class);

        new EasyEventDispatcherPublicCompilerPass()
            ->process($container);

        self::assertTrue($container->getDefinition(EventDispatcherInterface::class)->isPublic());
    }
}
