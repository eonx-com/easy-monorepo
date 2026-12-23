<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Psr\Log\NullLogger;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autoconfigure()
        ->autowire();

    $services->load('EonX\\EasySchedule\\Tests\\Fixture\\App\\', '../src/*')
        ->exclude([
            '../src/Application',
            '../src/Entity',
            '../src/Kernel',
        ]);

    $services->set('logger', NullLogger::class);
};
