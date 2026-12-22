<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyLock\Tests\Unit\Bundle\EasyLockBundleTest::provideInvalidConfigs
 */
return App::config([
    'easy_lock' => [
        'messenger' => [
            'middleware' => [
                'lock_not_acquired_log_level' => 'some-level',
            ],
        ],
    ],
]);
