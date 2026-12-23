<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_utils' => [
        'string_trimmer' => [
            'enabled' => true,
            'except_keys' => ['password'],
        ],
    ],
]);
