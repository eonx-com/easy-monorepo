<?php
declare(strict_types=1);

use EonX\EasyRequestId\Tests\Fixture\App\Controller\FailureController;
use EonX\EasyRequestId\Tests\Fixture\App\Controller\RequestIdController;
use EonX\EasyRequestId\Tests\Fixture\App\Controller\SubRequestController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('failure', '/failure')
        ->controller(FailureController::class);

    $routes->add('request_id', '/request-id')
        ->controller(RequestIdController::class);

    $routes->add('sub_request', '/sub-request')
        ->controller(SubRequestController::class);
};
