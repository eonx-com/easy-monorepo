<?php
declare(strict_types=1);

use EonX\EasyApiToken\Tests\Fixture\App\Controller\TokenController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('token', '/{area}/token')
        ->controller(TokenController::class);
};
