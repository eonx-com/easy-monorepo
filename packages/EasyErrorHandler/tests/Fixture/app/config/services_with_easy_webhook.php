<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use EonX\EasyLock\Common\Locker\Locker;
use EonX\EasyLock\Common\Locker\LockerInterface;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(Connection::class)
        ->factory([DriverManager::class, 'getConnection'])
        ->args([
            [
                'driver' => 'pdo_sqlite',
                'memory' => true,
            ],
        ]);

    $services->set(LockerInterface::class, Locker::class)
        ->args([
            inline_service(LockFactory::class)
                ->args([inline_service(InMemoryStore::class)]),
        ]);
};
