<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'doctrine' => [
        'dbal' => [
            'connections' => [
                'default' => [
                    'driver' => 'pdo_mysql',
                    'host' => '127.0.0.1',
                    'mapping_types' => [
                        'some_type' => 'string',
                        'other_type' => 'integer',
                    ],
                    'memory' => false,
                    'port' => '%env(int:EASY_SWOOLE_TEST_DATABASE_PORT)%',
                    'server_version' => '8.4.5',
                ],
                'replicated' => [
                    'driver' => 'pdo_mysql',
                    'replicas' => [
                        'first' => [
                            'host' => 'some-replica',
                        ],
                    ],
                    'server_version' => '8.4.5',
                ],
            ],
            'default_connection' => 'default',
        ],
    ],
]);
