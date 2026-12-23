<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLogging\Provider\ArrayHandlerConfigProvider;
use EonX\EasyLogging\Tests\Stub\Processor\SelfConfigProvidingProcessorStub;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set('some-abstract-service', ArrayHandlerConfigProvider::class)
        ->abstract();
    $services->set('some-service-without-existing-class', 'SomeNotExistingClass');
    $services->set(SelfConfigProvidingProcessorStub::class)
        ->tag('monolog.processor');
    $services->set('some-handler-config-provider', ArrayHandlerConfigProvider::class)
        ->args([[]]);
};
