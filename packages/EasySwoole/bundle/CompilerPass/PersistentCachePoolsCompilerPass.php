<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Bundle\CompilerPass;

use EonX\EasySwoole\Common\Resetter\SymfonyServicesAppStateResetter;
use Psr\Cache\CacheItemPoolInterface;
use Psr\SimpleCache\CacheInterface as SimpleCacheInterface;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * Removes the "kernel.reset" tag from the cache pools before ResettableServicePass collects the tagged services into
 * "services_resetter", so the cache pools keep their items between requests.
 */
final class PersistentCachePoolsCompilerPass implements CompilerPassInterface
{
    private const array CACHE_INTERFACES = [
        CacheItemPoolInterface::class,
        SimpleCacheInterface::class,
    ];

    private const string CACHE_POOL_TAG = 'cache.pool';

    private const string CACHE_TAGGABLE_TAG = 'cache.taggable';

    private const string KERNEL_RESET_TAG = 'kernel.reset';

    public function process(ContainerBuilder $container): void
    {
        // Resetting the services is disabled, so the cache pools are reset the Symfony way
        if ($container->hasDefinition(SymfonyServicesAppStateResetter::class) === false) {
            return;
        }

        foreach (\array_keys($container->findTaggedServiceIds(self::KERNEL_RESET_TAG)) as $serviceId) {
            $definition = $container->getDefinition($serviceId);

            if ($this->isCachePool($container, $definition)) {
                $definition->clearTag(self::KERNEL_RESET_TAG);
            }
        }
    }

    private function findParent(ContainerBuilder $container, Definition $definition): ?Definition
    {
        if ($definition instanceof ChildDefinition === false || $container->has($definition->getParent()) === false) {
            return null;
        }

        return $container->findDefinition($definition->getParent());
    }

    /**
     * Caches registered as plain autoconfigured services have the "kernel.reset" tag, but no "cache.pool" tag. A PSR-16
     * cache wrapping a pool resets the pool when it is reset.
     */
    private function hasCacheClass(ContainerBuilder $container, Definition $definition): bool
    {
        $class = $container->getParameterBag()
            ->resolveValue($definition->getClass());
        $reflectionClass = \is_string($class) ? $container->getReflectionClass($class, false) : null;

        if ($reflectionClass === null) {
            return false;
        }

        // The psr/simple-cache package is optional
        return \array_any(
            self::CACHE_INTERFACES,
            static fn(string $cacheInterface): bool => \interface_exists($cacheInterface)
                && $reflectionClass->implementsInterface($cacheInterface)
        );
    }

    private function isCachePool(ContainerBuilder $container, Definition $definition): bool
    {
        if ($definition->hasTag(self::CACHE_TAGGABLE_TAG)) {
            return true;
        }

        $isClassChecked = false;

        // Walk up the parents, as since Symfony 8.2 the adapters of a chain pool inherit the tag from their parent only
        for ($current = $definition; $current !== null; $current = $this->findParent($container, $current)) {
            if ($current->hasTag(self::CACHE_POOL_TAG)) {
                return true;
            }

            // Only the nearest class counts, as a child can override the class of its parent
            if ($isClassChecked === false && $current->getClass() !== null) {
                if ($this->hasCacheClass($container, $current)) {
                    return true;
                }

                $isClassChecked = true;
            }
        }

        return false;
    }
}
