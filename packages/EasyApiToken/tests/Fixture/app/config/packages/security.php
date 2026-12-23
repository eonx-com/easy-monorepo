<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'security' => [
        'firewalls' => [
            'admin' => [
                'pattern' => '^/admin/',
                'stateless' => true,
            ],
            'api' => [
                'pattern' => '^/api/',
                'stateless' => true,
            ],
        ],
    ],
]);
