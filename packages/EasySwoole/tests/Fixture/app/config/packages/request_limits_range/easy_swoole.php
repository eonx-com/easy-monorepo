<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_swoole' => [
        'request_limits' => [
            'max' => \PHP_INT_MAX,
            'min' => 1000,
        ],
    ],
]);
