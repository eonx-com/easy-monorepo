<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLock\Tests\Stub\Middleware\HandlerMiddlewareStub;

return App::config([
    'framework' => [
        'messenger' => [
            'buses' => [
                'messenger.bus.default' => [
                    'middleware' => [HandlerMiddlewareStub::class],
                ],
            ],
        ],
        'test' => true,
        'validation' => true,
    ],
]);
