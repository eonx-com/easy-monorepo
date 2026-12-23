<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'framework' => [
        'csrf_protection' => [
            'stateless_token_ids' => ['authenticate'],
        ],
        'profiler' => [
            'collect' => false,
        ],
        'secret' => 'some-secret',
        'session' => [
            'storage_factory_id' => 'session.storage.factory.mock_file',
        ],
        'test' => true,
        'translator' => [
            'enabled' => true,
        ],
        'validation' => true,
    ],
]);
