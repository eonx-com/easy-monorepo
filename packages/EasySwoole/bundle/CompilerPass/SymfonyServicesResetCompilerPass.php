<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Bundle\CompilerPass;

use EonX\EasySwoole\Common\Resetter\SymfonyServicesAppStateResetter;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

final class SymfonyServicesResetCompilerPass implements CompilerPassInterface
{
    private const string SERVICES_RESETTER = 'services_resetter';

    private const string TAG_TRACKED_FOR_RESET = 'container.tracked_for_reset';

    public function process(ContainerBuilder $container): void
    {
        $symfonyServicesAppStateResetter = $container->getDefinition(SymfonyServicesAppStateResetter::class);

        if ($container->hasDefinition(self::SERVICES_RESETTER) === false) {
            $symfonyServicesAppStateResetter->setArgument('$servicesResetter', null);

            return;
        }

        $servicesResetter = $container->getDefinition(self::SERVICES_RESETTER);
        $this->removeCachePools($container, $servicesResetter);

        // It is important to call `setArguments` instead of `setArgument` here
        $symfonyServicesAppStateResetter->setArguments([
            '$servicesResetter' => $servicesResetter,
        ]);
        $symfonyServicesAppStateResetter->setPublic(true);

        $container->setDefinition(self::SERVICES_RESETTER, $symfonyServicesAppStateResetter);
        $container->removeDefinition(SymfonyServicesAppStateResetter::class);
    }

    /**
     * Removes the cache pools from what ResettableServicePass collected, so they persist between requests.
     */
    private function removeCachePools(ContainerBuilder $container, Definition $servicesResetter): void
    {
        // Since Symfony 8.2, non-shared services are reset through this tag instead of the resetter arguments
        foreach (\array_keys($container->findTaggedServiceIds(self::TAG_TRACKED_FOR_RESET)) as $serviceId) {
            if ($this->shouldReset($serviceId) === false) {
                $container->getDefinition($serviceId)
                    ->clearTag(self::TAG_TRACKED_FOR_RESET);
            }
        }

        $arguments = $servicesResetter->getArguments();
        $resettableServices = $arguments[0] ?? null;

        if ($resettableServices instanceof IteratorArgument === false) {
            return;
        }

        $resettableServices = \array_filter(
            $resettableServices->getValues(),
            $this->shouldReset(...),
            \ARRAY_FILTER_USE_KEY
        );

        $servicesResetter->setArgument(0, new IteratorArgument($resettableServices));

        /** @var array<string, string|array> $resetMethods */
        $resetMethods = $arguments[1] ?? [];
        $servicesResetter->setArgument(1, \array_intersect_key($resetMethods, $resettableServices));
    }

    private function shouldReset(string $serviceId): bool
    {
        return \str_starts_with($serviceId, 'cache.') === false
            && \str_starts_with($serviceId, 'cache_') === false
            && \str_ends_with($serviceId, '.cache') === false
            && \str_ends_with($serviceId, '_cache') === false;
    }
}
