<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Bundle\CompilerPass;

use EonX\EasySwoole\Bundle\CompilerPass\SymfonyServicesResetCompilerPass;
use EonX\EasySwoole\Common\Resetter\SymfonyServicesAppStateResetter;
use EonX\EasySwoole\Tests\Stub\Resetter\ServicesResetterStub;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\CheckAliasValidityPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DependencyInjection\ServicesResetter;
use Symfony\Component\DependencyInjection\ServicesResetterInterface;
use Symfony\Component\HttpKernel\DependencyInjection\ServicesResetter as HttpKernelServicesResetter;
use Symfony\Component\HttpKernel\DependencyInjection\ServicesResetterInterface as HttpKernelServicesResetterInterface;

final class SymfonyServicesResetCompilerPassTest extends AbstractUnitTestCase
{
    /**
     * @see testItRemovesCachePoolFromServicesResetter
     * @see testItRemovesNonSharedCachePoolFromResetTracking
     */
    public static function provideCachePoolIds(): iterable
    {
        yield 'cache. prefix' => ['cache.app'];
        yield 'cache_ prefix' => ['cache_pool'];
        yield '.cache suffix' => ['app.cache'];
        yield '_cache suffix' => ['app_cache'];
    }

    public function testItKeepsServicesResetterWithoutResettableServicesArgument(): void
    {
        $container = self::createContainer();
        $container->setDefinition('services_resetter', new Definition(ServicesResetterStub::class));

        new SymfonyServicesResetCompilerPass()
            ->process($container);

        /** @var \Symfony\Component\DependencyInjection\Definition $innerServicesResetter */
        $innerServicesResetter = $container->getDefinition('services_resetter')
            ->getArgument('$servicesResetter');
        self::assertSame(ServicesResetterStub::class, $innerServicesResetter->getClass());
        self::assertSame([], $innerServicesResetter->getArguments());
    }

    #[DataProvider('provideCachePoolIds')]
    public function testItRemovesCachePoolFromServicesResetter(string $cachePoolId): void
    {
        $container = self::createContainer();
        $container->setDefinition(
            'services_resetter',
            new Definition(self::getServicesResetterClass(), [
                new IteratorArgument([
                    'app.cache_warmer' => new Reference('app.cache_warmer'),
                    $cachePoolId => new Reference($cachePoolId),
                ]),
                [
                    'app.cache_warmer' => 'reset',
                    $cachePoolId => 'reset',
                ],
            ])
        );

        new SymfonyServicesResetCompilerPass()
            ->process($container);

        /** @var \Symfony\Component\DependencyInjection\Definition $innerServicesResetter */
        $innerServicesResetter = $container->getDefinition('services_resetter')
            ->getArgument('$servicesResetter');
        /** @var \Symfony\Component\DependencyInjection\Argument\IteratorArgument $innerResettableServices */
        $innerResettableServices = $innerServicesResetter->getArgument(0);
        self::assertSame(self::getServicesResetterClass(), $innerServicesResetter->getClass());
        self::assertSame(['app.cache_warmer'], \array_keys($innerResettableServices->getValues()));
        self::assertSame(['app.cache_warmer' => 'reset'], $innerServicesResetter->getArgument(1));
    }

    #[DataProvider('provideCachePoolIds')]
    public function testItRemovesNonSharedCachePoolFromResetTracking(string $cachePoolId): void
    {
        $container = self::createContainer();
        $container->setDefinition(
            'services_resetter',
            new Definition(self::getServicesResetterClass(), [new IteratorArgument([]), []])
        );
        $container->setDefinition('app.cache_warmer', new Definition(stdClass::class))
            ->setShared(false)
            ->addTag('container.tracked_for_reset', ['method' => ['reset', false, null]]);
        $container->setDefinition($cachePoolId, new Definition(stdClass::class))
            ->setShared(false)
            ->addTag('container.tracked_for_reset', ['method' => ['reset', false, null]]);

        new SymfonyServicesResetCompilerPass()
            ->process($container);

        self::assertSame(
            ['app.cache_warmer'],
            \array_keys($container->findTaggedServiceIds('container.tracked_for_reset'))
        );
    }

    public function testItReplacesServicesResetterWithPublicAppStateResetter(): void
    {
        $container = self::createContainer();
        $container->setDefinition(
            'services_resetter',
            new Definition(self::getServicesResetterClass(), [new IteratorArgument([]), []])
        );
        $container->setAlias(self::getServicesResetterInterface(), 'services_resetter');

        new SymfonyServicesResetCompilerPass()
            ->process($container);
        new CheckAliasValidityPass()
            ->process($container);

        $servicesResetter = $container->getDefinition('services_resetter');
        self::assertSame(SymfonyServicesAppStateResetter::class, $servicesResetter->getClass());
        self::assertTrue($servicesResetter->isPublic());
        self::assertFalse($container->hasDefinition(SymfonyServicesAppStateResetter::class));
    }

    public function testItSetsNoServicesResetterWhenThereIsNone(): void
    {
        $container = self::createContainer();

        new SymfonyServicesResetCompilerPass()
            ->process($container);

        self::assertNull(
            $container->getDefinition(SymfonyServicesAppStateResetter::class)
                ->getArgument('$servicesResetter')
        );
    }

    public function testItSkipsWhenResetServicesIsDisabled(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(
            'services_resetter',
            new Definition(self::getServicesResetterClass(), [new IteratorArgument([]), []])
        );

        new SymfonyServicesResetCompilerPass()
            ->process($container);

        self::assertSame(self::getServicesResetterClass(), $container->getDefinition('services_resetter')->getClass());
    }

    private static function createContainer(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setDefinition(
            SymfonyServicesAppStateResetter::class,
            new Definition(SymfonyServicesAppStateResetter::class)
        );

        return $container;
    }

    /**
     * @return class-string
     */
    private static function getServicesResetterClass(): string
    {
        // Symfony 8.1 moved ServicesResetter from HttpKernel to the DependencyInjection component
        return \class_exists(ServicesResetter::class) ? ServicesResetter::class : HttpKernelServicesResetter::class;
    }

    /**
     * @return class-string
     */
    private static function getServicesResetterInterface(): string
    {
        // Symfony 8.1 deprecated the HttpKernel ServicesResetterInterface in favour of the DependencyInjection one
        return \interface_exists(ServicesResetterInterface::class)
            ? ServicesResetterInterface::class
            : HttpKernelServicesResetterInterface::class;
    }
}
