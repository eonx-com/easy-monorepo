<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyDecision\Middleware\ResetDecisionMiddleware;
use EonX\EasyDecision\Tests\Fixture\App\Message\SomeMessage;

return App::config([
    'framework' => [
        'messenger' => [
            'buses' => [
                'messenger.bus.default' => [
                    'middleware' => [ResetDecisionMiddleware::class],
                ],
            ],
            'routing' => [
                SomeMessage::class => 'async',
            ],
            'transports' => [
                'async' => [
                    'dsn' => 'in-memory-persistent://',
                ],
            ],
        ],
        'profiler' => true,
        'test' => true,
        'validation' => true,
    ],
]);
