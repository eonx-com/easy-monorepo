<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLock\Bundle\Enum\BundleParam;
use EonX\EasyLock\Common\Locker\LockerInterface;
use EonX\EasyLock\Common\Registry\AcquiredLockRegistry;
use EonX\EasyLock\Console\Listener\RefreshAcquiredLocksListener;
use Symfony\Component\Console\ConsoleEvents;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services
        ->set(AcquiredLockRegistry::class)
        ->tag('monolog.logger', ['channel' => BundleParam::LogChannel->value]);

    $services
        ->get(LockerInterface::class)
        ->arg('$acquiredLockRegistry', service(AcquiredLockRegistry::class));

    $services
        ->set(RefreshAcquiredLocksListener::class)
        ->tag('kernel.event_listener', ['event' => ConsoleEvents::SIGNAL]);
};
