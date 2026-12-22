<?php
declare(strict_types=1);

use EonX\EasySecurity\Tests\Fixture\App\Controller\SubRequestController;
use EonX\EasySecurity\Tests\Fixture\App\Controller\UserController;
use EonX\EasySecurity\Tests\Fixture\App\Controller\VoterController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->import('@EasySecurityBundle/config/routes.php');

    $routes->add('account_user', '/account/user')
        ->controller(UserController::class);
    $routes->add('api_permission', '/api/permission')
        ->controller([VoterController::class, 'permission']);
    $routes->add('api_provider', '/api/providers/{providerId}')
        ->controller([VoterController::class, 'provider']);
    $routes->add('api_role', '/api/role')
        ->controller([VoterController::class, 'role']);
    $routes->add('api_sub_request', '/api/sub-request')
        ->controller(SubRequestController::class);
    $routes->add('api_user', '/api/user')
        ->controller(UserController::class);
    $routes->add('entry_point_user', '/entry-point/user')
        ->controller(UserController::class);
};
