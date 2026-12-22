<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyApiToken\Firebase\Driver\FirebaseJwtDriver;
use EonX\EasyApiToken\Tests\Fixture\App\Controller\TokenController;
use EonX\EasyApiToken\Tests\Fixture\App\Provider\FirewallDecoderProvider;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(FirebaseJwtDriver::class)
        ->arg('$algo', 'RS256')
        ->arg('$privateKey', \file_get_contents(__DIR__ . '/../../keys/jwt_private.pem'))
        ->arg('$publicKey', \file_get_contents(__DIR__ . '/../../keys/jwt_public.pem'));

    $services->set(FirewallDecoderProvider::class);

    $services->set(TokenController::class)
        ->tag('controller.service_arguments');
};
