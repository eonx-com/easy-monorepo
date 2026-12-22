<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Psr\Log\LogLevel;

/**
 * @see \EonX\EasyLock\Tests\Unit\Bundle\EasyLockBundleTest::provideLogLevels
 */
return App::config([
    'easy_lock' => [
        'messenger' => [
            'middleware' => [
                'lock_not_acquired_log_level' => LogLevel::ERROR,
            ],
        ],
    ],
]);
