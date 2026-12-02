<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Bundle\CompilerPass;

use EonX\EasySwoole\Bundle\CompilerPass\SymfonyServicesResetCompilerPass;
use EonX\EasySwoole\Common\Resetter\SymfonyServicesAppStateResetter;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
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

    public function testItWrapsServicesResetterDefinitionUnchanged(): void
    {
        $container = self::createContainer();
        // PersistentCachePoolsCompilerPass keeps the cache pools out, so the cache pool here must stay
        $servicesResetterArguments = [
            new IteratorArgument([
                'cache.app' => new Reference('cache.app'),
            ]),
            [
                'cache.app' => 'reset',
            ],
        ];
        $container->setDefinition(
            'services_resetter',
            new Definition(self::getServicesResetterClass(), $servicesResetterArguments)
        );

        new SymfonyServicesResetCompilerPass()
            ->process($container);

        /** @var \Symfony\Component\DependencyInjection\Definition $innerServicesResetter */
        $innerServicesResetter = $container->getDefinition('services_resetter')
            ->getArgument('$servicesResetter');
        self::assertSame(self::getServicesResetterClass(), $innerServicesResetter->getClass());
        self::assertSame($servicesResetterArguments, $innerServicesResetter->getArguments());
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
