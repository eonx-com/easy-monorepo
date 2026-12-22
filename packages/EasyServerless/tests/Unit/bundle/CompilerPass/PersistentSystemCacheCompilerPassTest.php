<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Bundle\CompilerPass;

use EonX\EasyServerless\Bundle\CompilerPass\PersistentSystemCacheCompilerPass;
use EonX\EasyServerless\Bundle\EasyServerlessBundle;
use EonX\EasyServerless\Tests\Stub\Kernel\FrameworkKernelStub;
use EonX\EasyServerless\Tests\Unit\AbstractUnitTestCase;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\CacheBundle;
use Symfony\Component\Cache\DependencyInjection\CachePoolPass;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ResettableServicePass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Kernel\ServicesBundle;
use Symfony\Component\HttpKernel\DependencyInjection\ResettableServicePass as HttpKernelResettableServicePass;

final class PersistentSystemCacheCompilerPassTest extends AbstractUnitTestCase
{
    private const string CACHE_ITEM_KEY = 'key';

    private const array PERSISTENT_CACHE_POOLS = [
        'cache.app',
        'cache.app_alias_child',
        'cache.app_child',
        'cache.app_grandchild',
        'cache.app_tagged_grandchild',
        'cache.system',
        'cache.system_child',
        'cache.system_grandchild',
    ];

    private const array RESET_CACHE_POOLS = [
        'cache.chain',
        'cache.standalone',
    ];

    private string|false $lambdaTaskRoot = false;

    private bool $serverHadSamLocal = false;

    private mixed $serverSamLocal = null;

    protected function setUp(): void
    {
        // Start outside any Lambda, tests opt in by setting LAMBDA_TASK_ROOT
        $this->lambdaTaskRoot = \getenv('LAMBDA_TASK_ROOT');
        \putenv('LAMBDA_TASK_ROOT');
        $this->serverHadSamLocal = \array_key_exists('AWS_SAM_LOCAL', $_SERVER);
        $this->serverSamLocal = $_SERVER['AWS_SAM_LOCAL'] ?? null;
        unset($_SERVER['AWS_SAM_LOCAL']);
    }

    protected function tearDown(): void
    {
        \putenv($this->lambdaTaskRoot === false ? 'LAMBDA_TASK_ROOT' : 'LAMBDA_TASK_ROOT=' . $this->lambdaTaskRoot);

        if ($this->serverHadSamLocal) {
            $_SERVER['AWS_SAM_LOCAL'] = $this->serverSamLocal;
        }

        parent::tearDown();
    }

    public function testPassDoesNotAcceptCacheWithAnotherAdapterInLambda(): void
    {
        \putenv('LAMBDA_TASK_ROOT=/var/task');
        $container = new ContainerBuilder();
        $container->setDefinition('cache.app', new ChildDefinition('cache.adapter.filesystem'));

        $this->expectExceptionObject(new InvalidArgumentException(
            'For Serverless, "cache.app" service must extend "cache.adapter.array", got "cache.adapter.filesystem".'
        ));

        new PersistentSystemCacheCompilerPass()
            ->process($container);
    }

    public function testPassDoesNotAcceptCacheWithoutAdapterInLambda(): void
    {
        \putenv('LAMBDA_TASK_ROOT=/var/task');
        $container = new ContainerBuilder();
        $container->register('cache.system', ArrayAdapter::class);

        $this->expectExceptionObject(new InvalidArgumentException(\sprintf(
            'For Serverless, "cache.system" service must be a ChildDefinition, got "%s".',
            Definition::class
        )));

        new PersistentSystemCacheCompilerPass()
            ->process($container);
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
        // FrameworkBundle is registered before EasyServerlessBundle, as in applications
        new FrameworkBundle()
            ->build($container);
        $sut = new EasyServerlessBundle();
        // CachePoolPass adds the "kernel.reset" tags removed by the pass, and ResettableServicePass builds
        // "services_resetter" from the remaining ones
        $expectedPassOrder = [
            CachePoolPass::class,
            PersistentSystemCacheCompilerPass::class,
            // Symfony 8.1 moved ResettableServicePass from HttpKernel to the DependencyInjection component
            \class_exists(ResettableServicePass::class)
                ? ResettableServicePass::class
                : HttpKernelResettableServicePass::class,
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

    public function testServicesResetterDoesNotResetSystemCachePoolsInLambda(): void
    {
        \putenv('LAMBDA_TASK_ROOT=/var/task');
        $kernel = new FrameworkKernelStub(
            'test',
            true,
            [__DIR__ . '/../../../Fixture/config/framework_array_cache.php']
        );
        $kernel->boot();
        $container = $kernel->getContainer();
        foreach ([...self::PERSISTENT_CACHE_POOLS, ...self::RESET_CACHE_POOLS] as $cachePoolId) {
            /** @var \Psr\Cache\CacheItemPoolInterface $cachePool */
            $cachePool = $container->get($cachePoolId);
            $cachePool->save($cachePool->getItem(self::CACHE_ITEM_KEY)->set('value'));
        }
        /** @var \Symfony\Contracts\Service\ResetInterface $sut */
        $sut = $container->get('services_resetter');

        $sut->reset();

        foreach (self::PERSISTENT_CACHE_POOLS as $cachePoolId) {
            /** @var \Psr\Cache\CacheItemPoolInterface $cachePool */
            $cachePool = $container->get($cachePoolId);
            self::assertTrue(
                $cachePool->hasItem(self::CACHE_ITEM_KEY),
                \sprintf('Cache pool "%s" must not be reset between Lambda invocations.', $cachePoolId)
            );
        }
        // Pools not extending "cache.app" or "cache.system", and chain pools, are still reset
        foreach (self::RESET_CACHE_POOLS as $cachePoolId) {
            /** @var \Psr\Cache\CacheItemPoolInterface $cachePool */
            $cachePool = $container->get($cachePoolId);
            self::assertFalse(
                $cachePool->hasItem(self::CACHE_ITEM_KEY),
                \sprintf('Cache pool "%s" must be reset between Lambda invocations.', $cachePoolId)
            );
        }
    }

    public function testServicesResetterResetsSystemCachePoolsOutsideLambda(): void
    {
        $kernel = new FrameworkKernelStub(
            'test',
            true,
            [__DIR__ . '/../../../Fixture/config/framework_array_cache.php']
        );
        $kernel->boot();
        $container = $kernel->getContainer();
        foreach ([...self::PERSISTENT_CACHE_POOLS, ...self::RESET_CACHE_POOLS] as $cachePoolId) {
            /** @var \Psr\Cache\CacheItemPoolInterface $cachePool */
            $cachePool = $container->get($cachePoolId);
            $cachePool->save($cachePool->getItem(self::CACHE_ITEM_KEY)->set('value'));
        }
        /** @var \Symfony\Contracts\Service\ResetInterface $sut */
        $sut = $container->get('services_resetter');

        $sut->reset();

        foreach ([...self::PERSISTENT_CACHE_POOLS, ...self::RESET_CACHE_POOLS] as $cachePoolId) {
            /** @var \Psr\Cache\CacheItemPoolInterface $cachePool */
            $cachePool = $container->get($cachePoolId);
            self::assertFalse(
                $cachePool->hasItem(self::CACHE_ITEM_KEY),
                \sprintf('Cache pool "%s" must be reset outside Lambda.', $cachePoolId)
            );
        }
    }
}
