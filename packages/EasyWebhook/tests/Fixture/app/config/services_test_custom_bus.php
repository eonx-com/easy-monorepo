<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\Messenger\MessageBus;

return static function (ContainerConfigurator $container): void {
    $container->services()
        ->set('test.custom_bus', MessageBus::class)
        ->args([[]])
        ->public();
};
