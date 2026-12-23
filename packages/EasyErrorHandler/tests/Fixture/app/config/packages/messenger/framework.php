<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyErrorHandler\Tests\Fixture\App\Message\SomeMessage;

return App::config([
    'framework' => [
        'messenger' => [
            'routing' => [
                SomeMessage::class => 'async',
            ],
            'transports' => [
                'async' => [
                    'dsn' => 'in-memory://',
                    'retry_strategy' => [
                        'delay' => 0,
                        'max_retries' => 1,
                    ],
                ],
            ],
        ],
    ],
]);
