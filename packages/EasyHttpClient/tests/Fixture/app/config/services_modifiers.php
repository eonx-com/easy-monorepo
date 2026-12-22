<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyHttpClient\Tests\Fixture\App\Modifier\AnotherHeaderModifier;
use EonX\EasyHttpClient\Tests\Fixture\App\Modifier\SomeHeaderModifier;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(AnotherHeaderModifier::class);

    $services->set(SomeHeaderModifier::class);
};
