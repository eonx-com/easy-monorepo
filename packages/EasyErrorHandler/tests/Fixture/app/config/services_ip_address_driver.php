<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyErrorHandler\Common\Driver\IpAddressVerboseStrategyDriver;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(IpAddressVerboseStrategyDriver::class)
        ->arg('$ipAddresses', ['10.0.0.1']);
};
