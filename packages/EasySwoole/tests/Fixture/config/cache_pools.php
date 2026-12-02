<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasySwoole\Tests\Stub\Resetter\ServicesResetterStub;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('framework', [
        'cache' => [
            'app' => 'cache.adapter.array',
            'system' => 'cache.adapter.array',
            'pools' => [
                'app.array_pool' => [
                    'adapter' => 'cache.adapter.array',
                    'public' => true,
                ],
                'app.app_child_pool' => [
                    'adapter' => 'cache.app',
                    'public' => true,
                ],
                'app.chain_pool' => [
                    'adapters' => ['cache.adapter.array', 'cache.adapter.array'],
                    'public' => true,
                ],
                'app.psr16_pool' => [
                    'adapter' => 'cache.adapter.array',
                ],
                'app.tag_aware_pool' => [
                    'adapter' => 'cache.adapter.array',
                    'public' => true,
                    'tags' => true,
                ],
            ],
        ],
    ]);

    $containerConfigurator->extension('easy_swoole', [
        'doctrine' => false,
        'easy_admin' => false,
        'easy_batch' => false,
        'easy_bugsnag' => false,
        'easy_encryption' => false,
        'easy_logging' => false,
    ]);

    $services = $containerConfigurator->services();
    // Autoconfigured, so it gets the "kernel.reset" tag, but no "cache.pool" tag
    $services->set('app.array_adapter', ArrayAdapter::class)
        ->autoconfigure()
        ->public();
    // Autoconfigured, so it gets the "kernel.reset" tag, and resetting it resets the wrapped pool
    $services->set('app.psr16_cache', Psr16Cache::class)
        ->arg('$pool', service('app.psr16_pool'))
        ->autoconfigure()
        ->public();
    $services->set('app.cache', ServicesResetterStub::class)
        ->public()
        ->tag('kernel.reset', ['method' => 'reset']);
    // Since Symfony 8.1, non-shared services are reset through the "container.tracked_for_reset" tag
    $services->set('app.non_shared_pool')
        ->parent('cache.adapter.array')
        ->share(false)
        ->public()
        ->tag('cache.pool');
    $services->set('app.non_shared_service', ServicesResetterStub::class)
        ->share(false)
        ->public()
        ->tag('kernel.reset', ['method' => 'reset']);
};
