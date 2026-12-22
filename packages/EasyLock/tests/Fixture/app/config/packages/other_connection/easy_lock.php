<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyLock\Tests\Unit\Bundle\EasyLockBundleTest::testLockIsStoredInDatabaseOfConfiguredConnection
 * @see \EonX\EasyLock\Tests\Unit\Doctrine\Listener\EasyLockDoctrineSchemaListenerTest::provideEnvironmentsWithoutLockTable
 */
return App::config([
    'easy_lock' => [
        'connection' => 'doctrine.dbal.other_connection',
    ],
]);
