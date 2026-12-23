<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_bugsnag' => [
        'api_key' => 'some-api-key',
        'sensitive_data_sanitizer' => [
            'enabled' => false,
        ],
    ],
]);
