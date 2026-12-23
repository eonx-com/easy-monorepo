<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'framework' => [
        'messenger' => [
            'enabled' => true,
        ],
        'test' => true,
        'validation' => true,
    ],
]);
