<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_webhook' => [
        'async' => [
            'bus' => 'test.custom_bus',
        ],
    ],
]);
