<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_request_id' => [
        'http_headers' => [
            'correlation_id' => 'X-Custom-Correlation-Id',
            'request_id' => 'X-Custom-Request-Id',
        ],
    ],
]);
