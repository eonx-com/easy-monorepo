<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLock\Common\Locker\LockerInterface;
use EonX\EasyServerless\Bundle\Enum\ConfigParam;
use EonX\EasyServerless\EasyLock\Locker\LambdaDeadlineLocker;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services
        ->set(LambdaDeadlineLocker::class)
        ->decorate(LockerInterface::class)
        ->arg('$decorated', service('.inner'))
        ->arg('$ttlMarginSeconds', param(ConfigParam::EasyLockTtlMarginSeconds->value));
};
