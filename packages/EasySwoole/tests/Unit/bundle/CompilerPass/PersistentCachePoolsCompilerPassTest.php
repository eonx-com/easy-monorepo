<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Bundle\CompilerPass;

use EonX\EasySwoole\Bundle\CompilerPass\PersistentCachePoolsCompilerPass;
use EonX\EasySwoole\Bundle\CompilerPass\SymfonyServicesResetCompilerPass;
use EonX\EasySwoole\Bundle\EasySwooleBundle;
use EonX\EasySwoole\Common\Resetter\SymfonyServicesAppStateResetter;
use EonX\EasySwoole\Tests\Stub\Kernel\FrameworkKernelStub;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\CacheBundle;
use Symfony\Component\Cache\DependencyInjection\CachePoolPass;
use Symfony\Component\Cache\Psr16Cache;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ResettableServicePass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Kernel\ServicesBundle;
use Symfony\Component\DependencyInjection\ServicesResetter;
use Symfony\Component\HttpKernel\DependencyInjection\ResettableServicePass as HttpKernelResettableServicePass;

final class PersistentCachePoolsCompilerPassTest extends AbstractUnitTestCase
{
    private const string CACHE_ITEM_KEY = 'key';

    private const array PERSISTENT_CACHE_POOLS = [
        'app.app_child_pool',
        'app.array_adapter',
        'app.array_pool',
        'app.chain_pool',
        'app.tag_aware_pool',
        'cache.app',
        'cache.system',
    ];

    /**
     * @see testItRemovesResetTagFromCachePool
     */
    public static function provideCachePools(): iterable
    {
        yield 'cache adapter without the cache pool tag' => [
            'serviceId' => 'app.array_adapter',
            'definitions' => [
                'app.array_adapter' => new Definition(ArrayAdapter::class),
            ],
        ];
        yield 'PSR-16 cache' => [
            'serviceId' => 'app.psr16_cache',
            'definitions' => [
                'app.psr16_cache' => new Definition(Psr16Cache::class),
            ],
        ];
        yield 'cache adapter with the class from a parameter' => [
            'serviceId' => 'app.array_adapter',
            'definitions' => [
                'app.array_adapter' => new Definition('%app.array_adapter.class%'),
            ],
            'parameters' => [
                'app.array_adapter.class' => ArrayAdapter::class,
            ],
        ];
        yield 'cache pool' => [
            'serviceId' => 'app.pool',
            'definitions' => [
                'app.pool' => new Definition(stdClass::class)
                    ->addTag('cache.pool'),
            ],
        ];
        yield 'tag aware cache pool' => [
            'serviceId' => 'app.tag_aware_pool',
            'definitions' => [
                'app.tag_aware_pool' => new Definition(stdClass::class)
                    ->addTag('cache.taggable', ['pool' => 'app.pool']),
            ],
        ];
        yield 'chained adapter inheriting the tag from its parent' => [
            'serviceId' => '.app.chain_pool.chained.0',
            'definitions' => [
                'cache.adapter.array' => new Definition(stdClass::class)
                    ->setAbstract(true)
                    ->addTag('cache.pool'),
                '.app.chain_pool.chained.0' => new ChildDefinition('cache.adapter.array'),
            ],
        ];
        yield 'grandchild inheriting the tag through an alias' => [
            'serviceId' => 'app.grandchild_pool',
            'definitions' => [
                'cache.adapter.array' => new Definition(stdClass::class)
                    ->setAbstract(true)
                    ->addTag('cache.pool'),
                'app.child' => new ChildDefinition('app.parent_alias'),
                'app.grandchild_pool' => new ChildDefinition('app.child'),
            ],
            'parameters' => [],
            'aliases' => [
                'app.parent_alias' => 'cache.adapter.array',
            ],
        ];
    }

    /**
     * @see testItKeepsResetTagOnService
     */
    public static function provideServicesToReset(): iterable
    {
        yield 'service with a cache pool like id' => [
            'serviceId' => 'cache.app_helper',
            'definitions' => [
                'cache.app_helper' => new Definition(stdClass::class),
            ],
        ];
        yield 'child overriding the class of a cache adapter' => [
            'serviceId' => 'app.child',
            'definitions' => [
                'app.parent' => new Definition(ArrayAdapter::class)
                    ->setAbstract(true),
                'app.child' => new ChildDefinition('app.parent')
                    ->setClass(stdClass::class),
            ],
        ];
        yield 'service with a class that is not installed' => [
            'serviceId' => 'app.some_service',
            'definitions' => [
                'app.some_service' => new Definition('Some\\Missing\\Service'),
            ],
        ];

        yield 'child of a service that is not a cache pool' => [
            'serviceId' => 'app.child',
            'definitions' => [
                'app.parent' => new Definition(stdClass::class)
                    ->setAbstract(true),
                'app.child' => new ChildDefinition('app.parent'),
            ],
        ];
    }

    /**
     * @param array<string, \Symfony\Component\DependencyInjection\Definition> $definitions
     */
    #[DataProvider('provideServicesToReset')]
    public function testItKeepsResetTagOnService(string $serviceId, array $definitions): void
    {
        $container = self::createContainer($definitions);

        new PersistentCachePoolsCompilerPass()
            ->process($container);

        self::assertTrue($container->getDefinition($serviceId)->hasTag('kernel.reset'));
    }

    public function testItKeepsResetTagWhenResetServicesIsDisabled(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('app.pool', new Definition(stdClass::class))
            ->addTag('cache.pool')
            ->addTag('kernel.reset', ['method' => 'reset']);

        new PersistentCachePoolsCompilerPass()
            ->process($container);

        self::assertTrue($container->getDefinition('app.pool')->hasTag('kernel.reset'));
    }

    /**
     * @param array<string, \Symfony\Component\DependencyInjection\Definition> $definitions
     * @param array<string, string> $parameters
     * @param array<string, string> $aliases
     */
    #[DataProvider('provideCachePools')]
    public function testItRemovesResetTagFromCachePool(
        string $serviceId,
        array $definitions,
        array $parameters = [],
        array $aliases = [],
    ): void {
        $container = self::createContainer($definitions);
        foreach ($parameters as $name => $value) {
            $container->setParameter($name, $value);
        }
        foreach ($aliases as $alias => $id) {
            $container->setAlias($alias, $id);
        }

        new PersistentCachePoolsCompilerPass()
            ->process($container);

        self::assertFalse($container->getDefinition($serviceId)->hasTag('kernel.reset'));
    }

    public function testPassRunsBetweenCachePoolPassAndResettableServicePass(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.debug', false);
        // Since Symfony 8.1, FrameworkBundle requires ServicesBundle, which registers ResettableServicePass
        if (\class_exists(ServicesBundle::class)) {
            new ServicesBundle()
                ->build($container);
        }
        // Since Symfony 8.2, FrameworkBundle requires CacheBundle, which registers CachePoolPass
        if (\class_exists(CacheBundle::class)) {
            new CacheBundle()
                ->build($container);
        }
        // FrameworkBundle is registered before EasySwooleBundle, as in applications
        new FrameworkBundle()
            ->build($container);
        $sut = new EasySwooleBundle();
        $expectedPassOrder = [
            CachePoolPass::class,
            PersistentCachePoolsCompilerPass::class,
            // Symfony 8.1 moved ResettableServicePass from HttpKernel to the DependencyInjection component
            \class_exists(ResettableServicePass::class)
                ? ResettableServicePass::class
                : HttpKernelResettableServicePass::class,
            SymfonyServicesResetCompilerPass::class,
        ];

        $sut->build($container);

        $passes = \array_map(
            static fn(CompilerPassInterface $pass): string => $pass::class,
            $container
                ->getCompilerPassConfig()
                ->getBeforeOptimizationPasses()
        );
        self::assertSame($expectedPassOrder, \array_values(\array_intersect($passes, $expectedPassOrder)));
    }

    public function testServicesResetterDoesNotResetCachePools(): void
    {
        $container = self::bootKernel();
        foreach (self::PERSISTENT_CACHE_POOLS as $cachePoolId) {
            /** @var \Psr\Cache\CacheItemPoolInterface $cachePool */
            $cachePool = $container->get($cachePoolId);
            $cachePool->save($cachePool->getItem(self::CACHE_ITEM_KEY)->set('value'));
        }
        /** @var \Psr\SimpleCache\CacheInterface $psr16Cache */
        $psr16Cache = $container->get('app.psr16_cache');
        $psr16Cache->set(self::CACHE_ITEM_KEY, 'value');
        /** @var \EonX\EasySwoole\Tests\Stub\Resetter\ServicesResetterStub $service */
        $service = $container->get('app.cache');
        /** @var \Symfony\Contracts\Service\ResetInterface $sut */
        $sut = $container->get('services_resetter');

        $sut->reset();

        foreach (self::PERSISTENT_CACHE_POOLS as $cachePoolId) {
            /** @var \Psr\Cache\CacheItemPoolInterface $cachePool */
            $cachePool = $container->get($cachePoolId);
            self::assertTrue(
                $cachePool->hasItem(self::CACHE_ITEM_KEY),
                \sprintf('Cache pool "%s" must not be reset between requests.', $cachePoolId)
            );
        }
        self::assertTrue(
            $psr16Cache->has(self::CACHE_ITEM_KEY),
            'PSR-16 cache "app.psr16_cache" must not be reset between requests.'
        );
        // Services that are not cache pools are reset, whatever their id
        self::assertSame(1, $service->getResetCount());
    }

    public function testServicesResetterDoesNotResetNonSharedCachePools(): void
    {
        $container = self::bootKernel();
        /** @var \Psr\Cache\CacheItemPoolInterface $cachePool */
        $cachePool = $container->get('app.non_shared_pool');
        $cachePool->save($cachePool->getItem(self::CACHE_ITEM_KEY)->set('value'));
        /** @var \EonX\EasySwoole\Tests\Stub\Resetter\ServicesResetterStub $service */
        $service = $container->get('app.non_shared_service');
        /** @var \Symfony\Contracts\Service\ResetInterface $sut */
        $sut = $container->get('services_resetter');

        $sut->reset();

        self::assertTrue($cachePool->hasItem(self::CACHE_ITEM_KEY));
        // Symfony 8.1 started to reset non-shared services, together with moving ServicesResetter to the
        // DependencyInjection component
        self::assertSame(\class_exists(ServicesResetter::class) ? 1 : 0, $service->getResetCount());
    }

    private static function bootKernel(): ContainerInterface
    {
        $kernel = new FrameworkKernelStub(
            __DIR__ . '/../../../../var',
            [__DIR__ . '/../../../Fixture/config/cache_pools.php'],
            [new EasySwooleBundle()]
        );
        $kernel->boot();

        return $kernel->getContainer();
    }

    /**
     * @param array<string, \Symfony\Component\DependencyInjection\Definition> $definitions
     */
    private static function createContainer(array $definitions): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setDefinition(
            SymfonyServicesAppStateResetter::class,
            new Definition(SymfonyServicesAppStateResetter::class)
        );
        $container->addDefinitions($definitions);
        foreach (\array_keys($definitions) as $serviceId) {
            $definition = $container->getDefinition($serviceId);

            if ($definition->isAbstract() === false) {
                $definition->addTag('kernel.reset', ['method' => 'reset']);
            }
        }

        return $container;
    }
}
