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
                    'memory' => false,
                    'port' => '%env(int:EASY_SWOOLE_TEST_DATABASE_PORT)%',
                    'server_version' => '8.4.5',
                ],
            ],
        ],
    ],
]);
