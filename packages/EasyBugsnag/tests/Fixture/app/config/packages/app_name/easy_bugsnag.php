<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_bugsnag' => [
        'app_name' => [
            'env_var' => 'SOME_APP_NAME',
        ],
    ],
]);
