<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyLock\Tests\Unit\Bundle\EasyLockBundleTest::provideConnections
 */
return App::config([
    'easy_lock' => [
        'connection' => 'database_connection',
    ],
]);
