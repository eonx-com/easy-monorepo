<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'framework' => [
        'secret' => 'some-secret',
        'serializer' => [
            'enabled' => true,
        ],
        'test' => true,
        'trusted_proxies' => null,
        'validation' => [
            'enabled' => true,
        ],
    ],
]);
