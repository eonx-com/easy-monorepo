<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLogging\Provider\ArrayHandlerConfigProvider;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set('some-abstract-service', ArrayHandlerConfigProvider::class)
        ->abstract();
    $services->set('some-synthetic-service', ArrayHandlerConfigProvider::class)
        ->synthetic();
};
