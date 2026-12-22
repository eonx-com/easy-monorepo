<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyLock\Tests\Unit\Bundle\EasyLockBundleTest::testMessageIsHandledWithoutLockWhenMessengerMiddlewareIsDisabled
 */
return App::config([
    'easy_lock' => [
        'messenger' => [
            'middleware' => [
                'enabled' => false,
            ],
        ],
    ],
]);
