<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Bundle\CompilerPass;

use EonX\EasySwoole\Bundle\CompilerPass\SymfonyServicesResetCompilerPass;
use EonX\EasySwoole\Common\Resetter\SymfonyServicesAppStateResetter;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use stdClass;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\CheckAliasValidityPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DependencyInjection\ServicesResetter;
use Symfony\Component\HttpKernel\DependencyInjection\ServicesResetter as HttpKernelServicesResetter;
use Symfony\Component\HttpKernel\DependencyInjection\ServicesResetterInterface;

final class SymfonyServicesResetCompilerPassTest extends AbstractUnitTestCase
{
    public function testItRemovesCachePoolsFromServicesResetter(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(
            SymfonyServicesAppStateResetter::class,
            new Definition(SymfonyServicesAppStateResetter::class)
        );
        $resettableServices = [];
        $resetMethods = [];
        foreach (['app.service', 'cache.app', 'cache_pool', 'app.cache', 'app_cache'] as $serviceId) {
            $resettableServices[$serviceId] = new Reference($serviceId);
            $resetMethods[$serviceId] = 'reset';
        }
        $container->setDefinition(
            'services_resetter',
            new Definition(self::getServicesResetterClass(), [
                new IteratorArgument($resettableServices),
                $resetMethods,
            ])
        );

        new SymfonyServicesResetCompilerPass()
            ->process($container);

        $servicesResetter = $container->getDefinition('services_resetter');
        /** @var \Symfony\Component\DependencyInjection\Definition $innerServicesResetter */
        $innerServicesResetter = $servicesResetter->getArgument('$servicesResetter');
        /** @var \Symfony\Component\DependencyInjection\Argument\IteratorArgument $innerResettableServices */
        $innerResettableServices = $innerServicesResetter->getArgument(0);
        self::assertSame(SymfonyServicesAppStateResetter::class, $servicesResetter->getClass());
        self::assertSame(self::getServicesResetterClass(), $innerServicesResetter->getClass());
        self::assertSame(['app.service'], \array_keys($innerResettableServices->getValues()));
        self::assertSame(['app.service' => 'reset'], $innerServicesResetter->getArgument(1));
    }

    public function testItRemovesNonSharedCachePoolsFromResetTracking(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(
            SymfonyServicesAppStateResetter::class,
            new Definition(SymfonyServicesAppStateResetter::class)
        );
        $container->setDefinition(
            'services_resetter',
            new Definition(self::getServicesResetterClass(), [new IteratorArgument([]), []])
        );
        foreach (['app.service', 'cache.app', 'cache_pool', 'app.cache', 'app_cache'] as $serviceId) {
            $container->setDefinition($serviceId, new Definition(stdClass::class))
                ->setShared(false)
                ->addTag('container.tracked_for_reset', ['method' => ['reset', false, null]]);
        }

        new SymfonyServicesResetCompilerPass()
            ->process($container);

        self::assertSame(
            ['app.service'],
            \array_keys($container->findTaggedServiceIds('container.tracked_for_reset'))
        );
    }

    public function testItReplacesServicesResetterWithValidInterfaceAlias(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(
            SymfonyServicesAppStateResetter::class,
            new Definition(SymfonyServicesAppStateResetter::class)
        );
        $container->setDefinition(
            'services_resetter',
            new Definition(self::getServicesResetterClass(), [new IteratorArgument([]), []])
        );
        $container->setAlias(ServicesResetterInterface::class, 'services_resetter');

        new SymfonyServicesResetCompilerPass()
            ->process($container);
        new CheckAliasValidityPass()
            ->process($container);

        $servicesResetter = $container->getDefinition('services_resetter');
        self::assertSame(SymfonyServicesAppStateResetter::class, $servicesResetter->getClass());
        self::assertFalse($container->hasDefinition(SymfonyServicesAppStateResetter::class));
    }

    public function testItSetsNoServicesResetterWhenThereIsNone(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(
            SymfonyServicesAppStateResetter::class,
            new Definition(SymfonyServicesAppStateResetter::class)
        );

        new SymfonyServicesResetCompilerPass()
            ->process($container);

        self::assertNull(
            $container->getDefinition(SymfonyServicesAppStateResetter::class)
                ->getArgument('$servicesResetter')
        );
    }

    /**
     * @return class-string
     */
    private static function getServicesResetterClass(): string
    {
        // Symfony 8.1 moved ServicesResetter from HttpKernel to the DependencyInjection component
        return \class_exists(ServicesResetter::class) ? ServicesResetter::class : HttpKernelServicesResetter::class;
    }
}
