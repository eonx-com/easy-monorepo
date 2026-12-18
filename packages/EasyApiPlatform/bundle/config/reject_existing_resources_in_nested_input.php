<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyApiPlatform\Bundle\Enum\ConfigParam;
use EonX\EasyApiPlatform\Common\Denormalizer\NestedResourceInputDenormalizer;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(NestedResourceInputDenormalizer::class)
        ->arg('$ignoredResources', param(ConfigParam::RejectExistingResourcesInNestedInputIgnoredResources->value))
        ->autoconfigure(false)
        ->tag('serializer.normalizer', ['priority' => 10]);
};
