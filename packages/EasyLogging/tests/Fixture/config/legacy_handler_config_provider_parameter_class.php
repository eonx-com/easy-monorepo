<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLogging\Provider\ArrayHandlerConfigProvider;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->parameters()
        ->set('some-class', ArrayHandlerConfigProvider::class);

    $containerConfigurator->services()
        ->set('some-handler-config-provider', '%some-class%')
        ->args([[]]);
};
