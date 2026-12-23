<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_swoole' => [
        'access_log' => false,
        'doctrine' => false,
        'easy_admin' => false,
        'easy_encryption' => false,
        'easy_logging' => false,
        'request_limits' => false,
        'reset_services' => false,
    ],
]);
