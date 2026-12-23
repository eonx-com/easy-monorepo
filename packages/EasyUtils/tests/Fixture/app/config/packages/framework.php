<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'framework' => [
        'serializer' => [
            'enabled' => true,
        ],
        'test' => true,
        'translator' => [
            'enabled' => true,
        ],
        'validation' => true,
    ],
]);
