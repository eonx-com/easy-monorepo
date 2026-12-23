<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_swoole' => [
        'access_log' => [
            'do_not_log_paths' => ['buffered-output'],
            'log_query_string' => true,
            'timezone' => 'Asia/Dubai',
        ],
    ],
]);
