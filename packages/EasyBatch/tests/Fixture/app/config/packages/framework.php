<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'framework' => [
        'messenger' => [
            'failure_transport' => 'failed',
            'routing' => [
                '*' => 'async',
            ],
            'transports' => [
                'async' => [
                    'dsn' => 'in-memory-persistent://',
                    'retry_strategy' => [
                        'delay' => 0,
                    ],
                ],
                'failed' => [
                    'dsn' => 'in-memory-persistent://',
                ],
            ],
        ],
        'secret' => 'some-kernel-secret',
        'test' => true,
        'validation' => true,
    ],
]);
