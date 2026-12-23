<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyErrorHandler\Common\Factory\ErrorResponseFactoryInterface;
use EonX\EasyErrorHandler\Common\Factory\SymfonySerializerErrorResponseFactory;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(ErrorResponseFactoryInterface::class, SymfonySerializerErrorResponseFactory::class)
        ->arg('$errorFormats', [
            'json' => ['application/problem+json'],
            'xml' => ['text/xml'],
        ]);
};
