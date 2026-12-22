<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyUtils\Tests\Fixture\App\Sanitizer\PhoneStringSanitizer;
use EonX\EasyUtils\Tests\Fixture\App\Transformer\CustomerObjectTransformer;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(PhoneStringSanitizer::class);

    $services->set(CustomerObjectTransformer::class);
};
