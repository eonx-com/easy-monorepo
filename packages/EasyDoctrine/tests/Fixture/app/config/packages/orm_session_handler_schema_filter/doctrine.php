<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'doctrine' => [
        'dbal' => [
            'connections' => [
                'default' => [
                    'schema_filter' => '~^(?!app_sessions$)~',
                ],
                'other' => [
                    'driver' => 'pdo_sqlite',
                    'schema_filter' => '~^(?!app_sessions$)~',
                    'url' => 'sqlite:///:memory:',
                ],
            ],
        ],
        'orm' => [
            'entity_managers' => [
                'other' => [
                    'connection' => 'other',
                ],
            ],
        ],
    ],
]);
