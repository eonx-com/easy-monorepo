<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLock\Messenger\Middleware\ProcessWithLockMiddleware;
use EonX\EasyLock\Tests\Stub\Middleware\HandlerMiddlewareStub;

/**
 * @see \EonX\EasyLock\Tests\Unit\Bundle\EasyLockBundleTest::testMessageIsHandledWhenMessengerMiddlewareIsInAppConfig
 */
return App::config([
    'framework' => [
        'messenger' => [
            'buses' => [
                'messenger.bus.default' => [
                    'middleware' => [
                        ProcessWithLockMiddleware::class,
                        HandlerMiddlewareStub::class,
                    ],
                ],
            ],
        ],
    ],
]);
