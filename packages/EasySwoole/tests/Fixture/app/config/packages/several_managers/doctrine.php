<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'doctrine' => [
        'dbal' => [
            'connections' => [
                'second' => [
                    'driver' => 'pdo_sqlite',
                    'keep_replica' => true,
                    'path' => '%kernel.cache_dir%/primary.sqlite',
                    'replicas' => [
                        'first' => [
                            'path' => '%kernel.cache_dir%/replica.sqlite',
                        ],
                    ],
                ],
            ],
            'default_connection' => 'default',
        ],
        'orm' => [
            'default_entity_manager' => 'default',
            'entity_managers' => [
                'second' => [
                    'connection' => 'second',
                ],
            ],
        ],
    ],
]);
