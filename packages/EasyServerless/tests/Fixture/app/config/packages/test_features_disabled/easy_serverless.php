<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_serverless' => [
        'assets_separate_domain' => [
            'enabled' => false,
        ],
        'console' => [
            'enabled' => false,
        ],
        'health' => [
            'enabled' => false,
        ],
        'security_headers' => [
            'enabled' => false,
        ],
    ],
]);
