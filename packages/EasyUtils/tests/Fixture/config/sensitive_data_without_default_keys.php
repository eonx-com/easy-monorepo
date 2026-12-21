<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_utils' => [
        'sensitive_data_sanitizer' => [
            'keys_to_mask' => ['custom'],
            'use_default_keys_to_mask' => false,
        ],
    ],
]);
