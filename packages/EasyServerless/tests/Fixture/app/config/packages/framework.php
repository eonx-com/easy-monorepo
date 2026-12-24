<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyServerless\Tests\Fixture\App\Factory\SqsResponseFactory;

return App::config([
    'framework' => [
        'assets' => true,
        'cache' => [
            'app' => 'cache.adapter.array',
            'system' => 'cache.adapter.array',
        ],
        'http_client' => [
            'mock_response_factory' => SqsResponseFactory::class,
        ],
        'messenger' => [
            'transports' => [
                'async' => [
                    'dsn' => 'in-memory://',
                    'retry_strategy' => [
                        'max_retries' => 3,
                    ],
                ],
                'custom' => [
                    'dsn' => 'in-memory://',
                    'retry_strategy' => [
                        'delay' => 50000,
                        'max_retries' => 3,
                    ],
                ],
            ],
        ],
        'secret' => 'some-secret',
        'test' => true,
        'validation' => true,
    ],
]);
