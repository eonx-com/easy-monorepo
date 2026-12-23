<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_swoole' => [
        'doctrine' => [
            'coroutine_pdo' => [
                'default_heartbeat' => '%env(bool:EASY_SWOOLE_TEST_HEARTBEAT)%',
                'default_max_idle_time' => 30.0,
                'default_pool_size' => 2,
            ],
        ],
    ],
    'parameters' => [
        'env(EASY_SWOOLE_TEST_HEARTBEAT)' => 'false',
    ],
]);
