<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_utils' => [
        'sensitive_data_sanitizer' => [
            'use_default_object_transformers' => false,
        ],
    ],
]);
