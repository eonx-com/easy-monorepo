<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'doctrine' => [
        'dbal' => [
            'connections' => [
                'default' => [
                    'keep_replica' => true,
                    'memory' => false,
                    'path' => '%kernel.cache_dir%/primary.sqlite',
                    'replicas' => [
                        'first' => [
                            'path' => '%kernel.cache_dir%/replica.sqlite',
                        ],
                    ],
                ],
            ],
        ],
    ],
]);
