<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'doctrine' => [
        'dbal' => [
            'connections' => [
                'default' => [
                    'user' => 'aws-user',
                ],
            ],
        ],
    ],
    'imports' => [
        [
            'resource' => '../coroutine_pdo/*.php',
        ],
    ],
]);
