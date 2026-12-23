<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_webhook' => [
        'ssrf_protection' => [
            'allowed_ranges' => ['203.0.113.5/32'],
        ],
    ],
]);
