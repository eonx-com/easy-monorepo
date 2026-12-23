<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_webhook' => [
        'request_limits' => [
            'enabled' => false,
            'max_duration' => 22,
            'max_response_bytes' => 33,
            'timeout' => 11,
        ],
        'ssrf_protection' => [
            'allowed_hosts' => ['some-host.example'],
            'allowed_ranges' => ['10.0.0.0/8'],
            'enabled' => false,
            'extra_blocked_ranges' => ['203.0.113.0/24'],
        ],
    ],
]);
