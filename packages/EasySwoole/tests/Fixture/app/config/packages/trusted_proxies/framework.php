<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\HttpFoundation\Request;

return App::config([
    'framework' => [
        'trusted_headers' => [Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO],
        'trusted_proxies' => '10.0.0.1, REMOTE_ADDR',
    ],
]);
